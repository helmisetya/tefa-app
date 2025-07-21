<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class DataProyekController extends Controller
{
    private function getMahasiswaId(){         
        $mahasiswaId = session('mahasiswa_id');              
        if (!$mahasiswaId) {
            return response()->json(['message' => 'Data mahasiswa tidak ditemukan'], 404);
        }          
        return $mahasiswaId;
    } 

    public function getDefaultProject()
    {
        $mahasiswaId = $this->getMahasiswaId();
        
        if (!$mahasiswaId) {
            return null;
        }
        
        // Ambil semua proyek yang diikuti mahasiswa sebagai anggota
        $proyekList = DB::table('m_proyek')
            ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
            ->join('t_project_member_mahasiswa', 'm_proyek.proyek_id', '=', 't_project_member_mahasiswa.proyek_id')
            ->select(
                'm_proyek.proyek_id',
                'm_proyek.nama_proyek',
                'm_proyek.status_proyek',
                'm_proyek.updated_at',
                'd_mitra_proyek.nama_mitra'
            )
            ->whereNull('m_proyek.deleted_at')
            ->whereNull('t_project_member_mahasiswa.deleted_at')
            ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId)
            ->get();
        
        if ($proyekList->isEmpty()) {
            return null;
        }
        
        // Priority 1: Cari proyek yang sedang "In Progress"
        $inProgressProjects = $proyekList->where('status_proyek', 'In Progress');
        
        if ($inProgressProjects->count() > 0) {
            // Jika ada lebih dari 1 proyek In Progress, pilih yang paling baru di-update
            return $inProgressProjects->sortByDesc('updated_at')->first();
        }
        
        // Priority 2: Jika tidak ada yang In Progress, pilih proyek terakhir yang di-update
        return $proyekList->sortByDesc('updated_at')->first();
    }

    public function searchProyek(Request $request)
    {
        $mahasiswaId = $this->getMahasiswaId();
        $search = $request->get('q');
        
        if (!$mahasiswaId) {
            return response()->json(['results' => []]);
        }
        
        $query = DB::table('m_proyek')
            ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
            ->join('t_project_member_mahasiswa', 'm_proyek.proyek_id', '=', 't_project_member_mahasiswa.proyek_id')
            ->select(
                'm_proyek.proyek_id',
                'm_proyek.nama_proyek',
                'm_proyek.status_proyek',
                'd_mitra_proyek.nama_mitra',
                DB::raw("'Anggota' as peran") // Mahasiswa selalu anggota
            )
            ->whereNull('m_proyek.deleted_at')
            ->whereNull('t_project_member_mahasiswa.deleted_at')
            ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId);
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('m_proyek.nama_proyek', 'like', '%' . $search . '%')
                  ->orWhere('d_mitra_proyek.nama_mitra', 'like', '%' . $search . '%');
            });
        }
        
        $projects = $query->orderBy('m_proyek.nama_proyek', 'asc')
                         ->limit(50)
                         ->get();
        
        $results = $projects->map(function($project) {
            return [
                'id' => $project->proyek_id,
                'text' => $project->nama_proyek,
                'status' => $project->status_proyek,
                'mitra' => $project->nama_mitra,
                'peran' => $project->peran
            ];
        });
        
        return response()->json(['results' => $results]);
    }

    public function getDataProyek(Request $request)
    {
        $mahasiswaId = $this->getMahasiswaId();
        
        // Cek apakah mahasiswa memiliki proyek
        $hasAnyProject = DB::table('m_proyek')
            ->whereNull('deleted_at')
            ->whereExists(function($subquery) use ($mahasiswaId) {
                $subquery->select(DB::raw(1))
                    ->from('t_project_member_mahasiswa')
                    ->whereRaw('t_project_member_mahasiswa.proyek_id = m_proyek.proyek_id')
                    ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId)
                    ->whereNull('t_project_member_mahasiswa.deleted_at');
            })
            ->exists();
        
        // Jika tidak punya proyek sama sekali, tampilkan halaman kosong
        if (!$hasAnyProject) {
            return view('pages.Mahasiswa.DataProyek.no_project', [
                'titleSidebar' => 'Data Proyek',
            ]);
        }
        
        // Ambil proyek aktif dari session
        $activeProyekId = session('active_proyek_id');
        
        // Jika ada proyek aktif, redirect ke detail proyek tersebut
        if ($activeProyekId) {
            // Validasi apakah mahasiswa memiliki akses ke proyek aktif ini
            $hasAccess = DB::table('m_proyek')
                ->where('proyek_id', $activeProyekId)
                ->whereNull('deleted_at')
                ->whereExists(function($subquery) use ($mahasiswaId) {
                    $subquery->select(DB::raw(1))
                        ->from('t_project_member_mahasiswa')
                        ->whereRaw('t_project_member_mahasiswa.proyek_id = m_proyek.proyek_id')
                        ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId)
                        ->whereNull('t_project_member_mahasiswa.deleted_at');
                })
                ->exists();
            
            if ($hasAccess) {
                return redirect()->route('mahasiswa.detailProyek', $activeProyekId);
            }
        }
        
        // Jika tidak ada proyek aktif atau tidak memiliki akses, tampilkan tabel proyek
        return $this->showTableDataProyek($request);
    }

    public function showTableDataProyek(Request $request)
    {
        $mahasiswaId = $this->getMahasiswaId();
        
        // Query untuk mengambil proyek yang diikuti mahasiswa sebagai anggota
        $query = DB::table('m_proyek')
            ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
            ->join('m_jenis_proyek', 'm_proyek.jenis_proyek_id', '=', 'm_jenis_proyek.jenis_proyek_id')
            ->join('t_project_member_mahasiswa', 'm_proyek.proyek_id', '=', 't_project_member_mahasiswa.proyek_id')
            ->select(
                'm_proyek.proyek_id',
                'm_proyek.nama_proyek',
                'm_proyek.deskripsi_proyek',
                'm_proyek.tanggal_mulai',
                'm_proyek.tanggal_selesai',
                'm_proyek.status_proyek',
                'd_mitra_proyek.nama_mitra',
                'm_jenis_proyek.nama_jenis_proyek',
                DB::raw("'Anggota' as peran") // Mahasiswa selalu sebagai anggota
            )
            ->whereNull('m_proyek.deleted_at')
            ->whereNull('t_project_member_mahasiswa.deleted_at')
            ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId);

        $search = $request->search;
            
        // Filter pencarian jika ada
        if ($request->has('search') && !empty($request->search)) {
            $query->where(function ($q) use ($search) {
                $q->where('m_proyek.nama_proyek', 'like', '%' . $search . '%')
                  ->orWhere('d_mitra_proyek.nama_mitra', 'like', '%' . $search . '%');
            });
        }
            
        // Ambil data dengan paginasi
        $data = $query->orderBy('m_proyek.created_at', 'desc')->paginate(10);
                
        return view('pages.Mahasiswa.DataProyek.table_data_proyek', compact('data', 'search'), [
            'titleSidebar' => 'Data Proyek',
        ]);
    }
    
    public function detailProyek($id, Request $request)
    {
        $mahasiswaId = session('mahasiswa_id');
            
        if (!$mahasiswaId) {
            return redirect()->route('mahasiswa.dashboard')->with('error', 'Data mahasiswa tidak ditemukan');
        }
        
        // Cek apakah mahasiswa adalah anggota proyek ini
        $isMember = DB::table('t_project_member_mahasiswa')
            ->where('proyek_id', $id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->whereNull('deleted_at')
            ->exists();
            
        if (!$isMember) {
            return redirect()->route('mahasiswa.dataProyek')->with('error', 'Anda tidak memiliki akses ke proyek ini');
        }
        
        $proyek = DB::table('m_proyek')
            ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
            ->join('m_jenis_proyek', 'm_proyek.jenis_proyek_id', '=', 'm_jenis_proyek.jenis_proyek_id')
            ->where('m_proyek.proyek_id', $id)
            ->select(
                'm_proyek.*', 
                'd_mitra_proyek.nama_mitra',
                'm_jenis_proyek.nama_jenis_proyek'
            )
            ->first();
            
        if (!$proyek) {
            return redirect()->route('mahasiswa.dataProyek')->with('error', 'Data proyek tidak ditemukan');
        }

        $jenisProyek = DB::table('m_jenis_proyek')->whereNull('deleted_at')->get();
        $daftarMitra = DB::table('d_mitra_proyek')->whereNull('deleted_at')->get();
        $dataDosen = DB::table('d_dosen')->whereNull('deleted_at')->get();       
        $dataProfesional = DB::table('d_profesional')->whereNull('deleted_at')->get();
        $dataMahasiswa = DB::table('d_mahasiswa')->whereNull('deleted_at')->get();

        // Mahasiswa hanya bisa melihat jenis dokumen tertentu
        $allowedDocumentTypes = [
            'Dokumen Teknis',
            'Dokumen Pengujian', 
            'Dokumen Lainnya',
            'Manual Book'
        ];
        
        $jenisDokumenPenunjang = DB::table('m_jenis_dokumen_penunjang')
            ->whereNull('deleted_at')
            ->whereIn('nama_jenis_dokumen_penunjang', $allowedDocumentTypes)
            ->get();

        // Anggota Proyek Dan Leader
        $projectLeader = DB::table('t_project_leader')
            ->where('proyek_id', $id)
            ->first();
            
        $leaderInfo = null;
        
        if ($projectLeader) {
            if ($projectLeader->leader_type === 'Dosen') {
                $leaderInfo = DB::table('d_dosen')
                    ->where('dosen_id', $projectLeader->leader_id)
                    ->select('dosen_id as id', 'nama_dosen as nama')
                    ->first();
            } elseif ($projectLeader->leader_type === 'Profesional') {
                $leaderInfo = DB::table('d_profesional')
                    ->where('profesional_id', $projectLeader->leader_id)
                    ->select('profesional_id as id', 'nama_profesional as nama')
                    ->first();
            }
        }
        
        // Ambil data anggota dosen, profesional, dan mahasiswa
        $anggotaDosen = $this->getAnggotaDosen($id);
        $anggotaMahasiswa = $this->getAnggotaMahasiswa($id);
        $anggotaProfesional = $this->getAnggotaProfesional($id);
        
        // Mahasiswa tidak bisa menjadi leader, jadi isLeader selalu false
        $isLeader = false;
        
        return view('pages.Mahasiswa.DataProyek.kelola_data_proyek', compact(
            'proyek',
            'projectLeader',
            'leaderInfo',
            'anggotaDosen',
            'anggotaProfesional',
            'anggotaMahasiswa',
            'isLeader',
            'isMember',
            'jenisProyek', 
            'daftarMitra', 
            'dataDosen',
            'dataProfesional',
            'dataMahasiswa',
            'jenisDokumenPenunjang'
        ), [
            'titleSidebar' => 'Detail Proyek',
        ]);
    }

    // Mahasiswa tidak bisa update data proyek, jadi method ini tidak diperlukan
    // Atau bisa dibuat untuk mengembalikan error 403
    public function updateDataProyek(Request $request, $proyekId)
    {
        return redirect()->back()
            ->with('error', 'Mahasiswa tidak memiliki izin untuk mengubah data proyek')
            ->with('section_error', 'detail_proyek');
    }

    // UNTUK ANGGOTA PROYEK
    private function getAnggotaDosen($proyekId){
        return DB::table('t_project_member_dosen')
            ->join('d_dosen', 't_project_member_dosen.dosen_id', '=', 'd_dosen.dosen_id')
            ->where('t_project_member_dosen.proyek_id', $proyekId)
            ->whereNull('t_project_member_dosen.deleted_at')
            ->select(
                't_project_member_dosen.project_member_dosen_id',
                'd_dosen.dosen_id',
                'd_dosen.nama_dosen',
                'd_dosen.nidn_dosen'
            )
            ->get();
    }

    private function getAnggotaMahasiswa($proyekId){
        return DB::table('t_project_member_mahasiswa')
            ->join('d_mahasiswa', 't_project_member_mahasiswa.mahasiswa_id', '=', 'd_mahasiswa.mahasiswa_id')
            ->where('t_project_member_mahasiswa.proyek_id', $proyekId)
            ->whereNull('t_project_member_mahasiswa.deleted_at')
            ->select(
                't_project_member_mahasiswa.project_member_mahasiswa_id',
                'd_mahasiswa.mahasiswa_id',
                'd_mahasiswa.nama_mahasiswa',
                'd_mahasiswa.nim_mahasiswa'
            )
            ->get();
    }
    
    private function getAnggotaProfesional($proyekId){
        return DB::table('t_project_member_profesional')
            ->join('d_profesional', 't_project_member_profesional.profesional_id', '=', 'd_profesional.profesional_id')
            ->join('d_user', 'd_profesional.user_id', '=', 'd_user.user_id')
            ->where('t_project_member_profesional.proyek_id', $proyekId)
            ->whereNull('t_project_member_profesional.deleted_at')
            ->select(
                't_project_member_profesional.project_member_profesional_id',
                'd_profesional.profesional_id',
                'd_profesional.nama_profesional',
                'd_user.email'
            )
            ->get();
    }

    public function setActiveProject(Request $request)
    {
        $request->validate([
            'proyek_id' => 'required|uuid'
        ]);
        
        $mahasiswaId = $this->getMahasiswaId();
        $proyekId = $request->proyek_id;
        
        // Validasi apakah mahasiswa memiliki akses ke proyek ini
        $hasAccess = DB::table('m_proyek')
            ->where('proyek_id', $proyekId)
            ->whereNull('deleted_at')
            ->whereExists(function($subquery) use ($mahasiswaId) {
                $subquery->select(DB::raw(1))
                    ->from('t_project_member_mahasiswa')
                    ->whereRaw('t_project_member_mahasiswa.proyek_id = m_proyek.proyek_id')
                    ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId)
                    ->whereNull('t_project_member_mahasiswa.deleted_at');
            })
            ->exists();
        
        if (!$hasAccess) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke proyek ini'
            ], 403);
        }
        
        // Simpan ke session
        session(['active_proyek_id' => $proyekId]);
        
        return response()->json([
            'success' => true,
            'message' => 'Proyek aktif berhasil diubah'
        ]);
    }
}