<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataUserController extends Controller
{
    public function getDataUser(Request $request){
        $search = $request->input('search');
        $filterType = $request->input('filter_type', null);
        
        // PERBAIKAN: Auto-detect filter type berdasarkan search context atau referer
        if (!$filterType && $search) {
            $filterType = $this->detectFilterTypeFromSearch($request, $search);
        }
        
        // Default ke dosen jika tidak ada filter type
        if (!$filterType) {
            $filterType = 'dosen';
        }
        
        // Log untuk debugging
        \Log::info('DataUser Request', [
            'search' => $search,
            'filter_type_param' => $request->input('filter_type'),
            'detected_filter_type' => $filterType,
            'referer' => $request->header('referer')
        ]);

        // Initialize variables with empty paginators
        $mahasiswa = $this->createEmptyPaginator();
        $dosen = $this->createEmptyPaginator();
        $profesional = $this->createEmptyPaginator();
        $bidangKeahlianMahasiswa = [];
        
        // Load data based on filter type
        switch ($filterType) {
            case 'mahasiswa':
                $mahasiswa = $this->getMahasiswaData($search);
                $bidangKeahlianMahasiswa = $this->getBidangKeahlianMahasiswa($mahasiswa);
                break;
                
            case 'dosen':
                $dosen = $this->getDosenData($search);
                break;
                
            case 'profesional':
                $profesional = $this->getProfesionalData($search);
                break;
                
            case 'all':
                $mahasiswa = $this->getMahasiswaData($search);
                $dosen = $this->getDosenData($search);
                $profesional = $this->getProfesionalData($search);
                $bidangKeahlianMahasiswa = $this->getBidangKeahlianMahasiswa($mahasiswa);
                break;
        }

        // Load combined user data (for backward compatibility if needed)
        $user = $this->getUserData($search, $filterType);

        // Calculate totals for summary cards
        $totalMahasiswa = $this->getTotalMahasiswa();
        $totalDosen = $this->getTotalDosen();
        $totalProfesional = $this->getTotalProfesional();

        return view('pages.Koordinator.data_user', compact(
            'user', 
            'search', 
            'filterType',
            'mahasiswa',
            'dosen', 
            'profesional',
            'bidangKeahlianMahasiswa',
            'totalMahasiswa',
            'totalDosen',
            'totalProfesional'
        ), [
            'titleSidebar' => 'Data User',
        ]);
    }

    private function detectFilterTypeFromSearch(Request $request, $search)
    {
        $referer = $request->header('referer');
        
        // Method 1: Detect dari URL referer
        if ($referer) {
            if (strpos($referer, 'data-profesional') !== false) {
                return 'profesional';
            }
            if (strpos($referer, 'data-mahasiswa') !== false) {
                return 'mahasiswa';
            }
            if (strpos($referer, 'data-dosen') !== false) {
                return 'dosen';
            }
        }
        
        // Method 2: Detect dari search content
        if ($search) {
            // Coba cari di data profesional dulu
            $profesionalCount = DB::table('d_profesional as profesional')
                ->join('d_user as user', 'profesional.user_id', '=', 'user.user_id')
                ->where(function($q) use ($search) {
                    $q->where('profesional.nama_profesional', 'like', "%$search%")
                      ->orWhere('user.email', 'like', "%$search%");
                })
                ->whereNull('profesional.deleted_at')
                ->count();
                
            // Coba cari di data mahasiswa
            $mahasiswaCount = DB::table('d_mahasiswa as mahasiswa')
                ->join('d_user as user', 'mahasiswa.user_id', '=', 'user.user_id')
                ->where(function($q) use ($search) {
                    $q->where('mahasiswa.nama_mahasiswa', 'like', "%$search%")
                      ->orWhere('mahasiswa.nim_mahasiswa', 'like', "%$search%")
                      ->orWhere('user.email', 'like', "%$search%");
                })
                ->whereNull('mahasiswa.deleted_at')
                ->count();
                
            // Coba cari di data dosen
            $dosenCount = DB::table('d_dosen as dosen')
                ->join('d_user as user', 'dosen.user_id', '=', 'user.user_id')
                ->where(function($q) use ($search) {
                    $q->where('dosen.nama_dosen', 'like', "%$search%")
                      ->orWhere('dosen.nidn_dosen', 'like', "%$search%")
                      ->orWhere('user.email', 'like', "%$search%");
                })
                ->whereNull('dosen.deleted_at')
                ->count();
            
            // Return filter type berdasarkan yang paling banyak hasil
            if ($profesionalCount > 0 && $profesionalCount >= $mahasiswaCount && $profesionalCount >= $dosenCount) {
                return 'profesional';
            }
            if ($mahasiswaCount > 0 && $mahasiswaCount >= $dosenCount) {
                return 'mahasiswa';
            }
            if ($dosenCount > 0) {
                return 'dosen';
            }
        }
        
        // Default fallback
        return 'dosen';
    }

    private function getMahasiswaData($search = null)
    {
        $query = DB::table('d_mahasiswa as mahasiswa')
            ->join('d_user as user', 'mahasiswa.user_id', '=', 'user.user_id')
            ->select('mahasiswa.*', 'user.*')
            ->whereNull('mahasiswa.deleted_at');
            
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('mahasiswa.nama_mahasiswa', 'like', "%$search%")
                ->orWhere('mahasiswa.nim_mahasiswa', 'like', "%$search%")
                ->orWhere('user.email', 'like', "%$search%");
            });
        }
        
        return $query->orderBy('user.created_at', 'desc')
                    ->paginate(10, ['*'], 'mahasiswa_page')
                    ->appends(['search' => $search, 'filter_type' => 'mahasiswa']);
    }

    private function getDosenData($search = null)
    {
        $query = DB::table('d_dosen as dosen')
            ->join('d_user as user', 'dosen.user_id', '=', 'user.user_id')
            ->select('dosen.*', 'user.*')
            ->whereNull('dosen.deleted_at');
            
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('dosen.nama_dosen', 'like', "%$search%")
                ->orWhere('dosen.nidn_dosen', 'like', "%$search%")
                ->orWhere('user.email', 'like', "%$search%");
            });
        }
        
        return $query->orderBy('user.created_at', 'desc')
                    ->paginate(10, ['*'], 'dosen_page')
                    ->appends(['search' => $search, 'filter_type' => 'dosen']);
    }

    private function getProfesionalData($search = null)
    {
        $query = DB::table('d_profesional as profesional')
            ->join('d_user as user', 'profesional.user_id', '=', 'user.user_id')
            ->select('profesional.*', 'user.*')
            ->whereNull('profesional.deleted_at');
            
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('profesional.nama_profesional', 'like', "%$search%")
                ->orWhere('user.email', 'like', "%$search%");
            });
        }
        
        return $query->orderBy('user.created_at', 'desc')
                    ->paginate(10, ['*'], 'profesional_page')
                    ->appends(['search' => $search, 'filter_type' => 'profesional']);
    }


    private function getBidangKeahlianMahasiswa($mahasiswa)
    {
        $mahasiswaIds = $mahasiswa->pluck('mahasiswa_id')->toArray();
        if (empty($mahasiswaIds)) {
            return [];
        }

        $bidangKeahlianData = DB::table('t_mahasiswa_bidang_keahlian as mbk')
            ->join('m_bidang_keahlian as bk', 'mbk.bidang_keahlian_id', '=', 'bk.bidang_keahlian_id')
            ->whereIn('mbk.mahasiswa_id', $mahasiswaIds)
            ->whereNull('mbk.deleted_at')
            ->whereNull('bk.deleted_at')
            ->select('mbk.mahasiswa_id', 'bk.nama_bidang_keahlian', 'bk.bidang_keahlian_id')
            ->orderBy('bk.nama_bidang_keahlian', 'asc')
            ->get();
            
        return $bidangKeahlianData->groupBy('mahasiswa_id');
    }


    private function getUserData($search = null, $filterType = 'all')
    {
        $query = DB::table('d_user')
            ->select(
                'd_user.user_id', 'd_user.email', 'd_user.role', 'd_user.status as status', 
                'd_user.created_at', 'd_user.updated_at', 'd_user.deleted_at',
                'd_dosen.dosen_id', 'd_dosen.nama_dosen as nama_dosen', 'd_dosen.nidn_dosen as nidn_dosen', 'd_dosen.telepon_dosen as telepon_dosen',
                'd_profesional.profesional_id', 'd_profesional.nama_profesional as nama_profesional', 'd_profesional.telepon_profesional as telepon_profesional',
                'd_mahasiswa.mahasiswa_id', 'd_mahasiswa.nama_mahasiswa as nama_mahasiswa', 'd_mahasiswa.nim_mahasiswa', 'd_mahasiswa.telepon_mahasiswa as telepon_mahasiswa',
                'd_koordinator.koordinator_id', 'd_koordinator.telepon_koordinator as telepon_koordinator', 'd_koordinator.nidn_koordinator as nidn_koordinator',
                'd_koordinator.nama_koordinator as nama_koordinator',
            )
            ->leftJoin('d_dosen', function($join) {
                $join->on('d_user.user_id', '=', 'd_dosen.user_id')
                     ->whereNull('d_dosen.deleted_at');
            })
            ->leftJoin('d_profesional', function($join) {
                $join->on('d_user.user_id', '=', 'd_profesional.user_id')
                     ->whereNull('d_profesional.deleted_at');
            })
            ->leftJoin('d_mahasiswa', function($join) {
                $join->on('d_user.user_id', '=', 'd_mahasiswa.user_id')
                     ->whereNull('d_mahasiswa.deleted_at');
            })
            ->leftJoin('d_koordinator', function($join) {
                $join->on('d_user.user_id', '=', 'd_koordinator.user_id')
                     ->whereNull('d_koordinator.deleted_at');
            })
            ->whereNull('d_user.deleted_at');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('d_user.email', 'like', "%{$search}%")
                  ->orWhere('d_user.role', 'like', "%{$search}%")
                  ->orWhere('d_dosen.nama_dosen', 'like', "%{$search}%")
                  ->orWhere('d_profesional.nama_profesional', 'like', "%{$search}%")
                  ->orWhere('d_mahasiswa.nama_mahasiswa', 'like', "%{$search}%")
                  ->orWhere('d_mahasiswa.nim_mahasiswa', 'like', "%{$search}%")
                  ->orWhere('d_dosen.nidn_dosen', 'like', "%{$search}%");
            });
        }

        // Apply role filter
        if ($filterType !== 'all') {
            $roleMap = [
                'mahasiswa' => 'Mahasiswa',
                'dosen' => 'Dosen', 
                'profesional' => 'Profesional'
            ];
            
            if (isset($roleMap[$filterType])) {
                $query->where('d_user.role', $roleMap[$filterType]);
            }
        }

        return $query->orderBy('d_user.created_at', 'desc')
                    ->paginate(10)
                    ->appends(['search' => $search, 'filter_type' => $filterType]);
    }


    private function getTotalMahasiswa()
    {
        return DB::table('d_mahasiswa')
            ->join('d_user', 'd_mahasiswa.user_id', '=', 'd_user.user_id')
            ->whereNull('d_mahasiswa.deleted_at')
            ->whereNull('d_user.deleted_at')
            ->count();
    }

    private function getTotalDosen()
    {
        return DB::table('d_dosen')
            ->join('d_user', 'd_dosen.user_id', '=', 'd_user.user_id')
            ->whereNull('d_dosen.deleted_at')
            ->whereNull('d_user.deleted_at')
            ->count();
    }

    private function getTotalProfesional()
    {
        return DB::table('d_profesional')
            ->join('d_user', 'd_profesional.user_id', '=', 'd_user.user_id')
            ->whereNull('d_profesional.deleted_at')
            ->whereNull('d_user.deleted_at')
            ->count();
    }


    private function createEmptyPaginator()
    {
        return new \Illuminate\Pagination\LengthAwarePaginator(
            collect([]), // empty collection
            0, // total
            10, // per page
            \Illuminate\Pagination\Paginator::resolveCurrentPage(), // current page
            [
                'path' => request()->url(),
                'pageName' => 'page',
            ]
        );
    }

    public function getDataAnggotaAktifProyek(Request $request){
        $search = $request->input('search');
        $filterType = $request->input('filter_type', null);
        
        if (!$filterType && $search) {
            $filterType = $this->detectFilterTypeFromSearch($request, $search);
        }
        
        if (!$filterType) {
            $filterType = 'dosen';
        }
        
        // Initialize variables
        $mahasiswa = $this->createEmptyPaginator();
        $dosen = $this->createEmptyPaginator();
        $profesional = $this->createEmptyPaginator();
        $bidangKeahlianMahasiswa = [];
        
        // PERBAIKAN: Initialize partisipasi variables
        $partisipasiDosen = $this->createEmptyPaginator();
        $partisipasiProfesional = $this->createEmptyPaginator();
        $partisipasiMahasiswa = $this->createEmptyPaginator();
        $searchPartisipasi = $request->input('search_partisipasi');

        switch ($filterType) {
            case 'mahasiswa':
                $mahasiswa = $this->getMahasiswaData($search);
                $bidangKeahlianMahasiswa = $this->getBidangKeahlianMahasiswa($mahasiswa);
                // Get partisipasi mahasiswa aktif proyek
                $partisipasiMahasiswa = $this->getPartisipasiMahasiswaAktifProyek($searchPartisipasi);
                break;
                
            case 'dosen':
                $dosen = $this->getDosenData($search);
                // PERBAIKAN: Get partisipasi dosen aktif proyek
                $partisipasiDosen = $this->getPartisipasiDosenAktifProyek($searchPartisipasi);
                break;
                
            case 'profesional':
                $profesional = $this->getProfesionalData($search);
                // Get partisipasi profesional aktif proyek
                $partisipasiProfesional = $this->getPartisipasiProfesionalAktifProyek($searchPartisipasi);
                break;
                
            case 'all':
                $mahasiswa = $this->getMahasiswaData($search);
                $dosen = $this->getDosenData($search);
                $profesional = $this->getProfesionalData($search);
                $bidangKeahlianMahasiswa = $this->getBidangKeahlianMahasiswa($mahasiswa);
                // Get all partisipasi
                $partisipasiDosen = $this->getPartisipasiDosenAktifProyek($searchPartisipasi);
                $partisipasiProfesional = $this->getPartisipasiProfesionalAktifProyek($searchPartisipasi);
                $partisipasiMahasiswa = $this->getPartisipasiMahasiswaAktifProyek($searchPartisipasi);
                break;
        }

        $user = $this->getUserData($search, $filterType);

        $totalMahasiswa = $this->getTotalMahasiswa();
        $totalDosen = $this->getTotalDosen();
        $totalProfesional = $this->getTotalProfesional();

        // PERBAIKAN: Kirim semua variabel yang dibutuhkan ke view
        return view('pages.Koordinator.data_anggota_aktif_proyek', compact(
            'user', 
            'search', 
            'filterType',
            'mahasiswa',
            'dosen', 
            'profesional',
            'partisipasiDosen',           // Add this
            'partisipasiProfesional',     // Add this
            'partisipasiMahasiswa',       // Add this
            'searchPartisipasi',          // Add this
            'bidangKeahlianMahasiswa',
            'totalMahasiswa',
            'totalDosen',
            'totalProfesional'
        ), [
            'titleSidebar' => 'Anggota Aktif Proyek',
        ]);
    }

    // PERBAIKAN: Pisahkan method untuk get data partisipasi dosen (return data, bukan view)
    private function getPartisipasiDosenAktifProyek($searchPartisipasi = null)
    {
        // Query untuk mendapatkan dosen yang berperan sebagai project leader
        $dosenLeaderQuery = DB::table('d_dosen as dosen')
            ->join('d_user as user', 'dosen.user_id', '=', 'user.user_id')
            ->join('t_project_leader as leader', 'dosen.dosen_id', '=', 'leader.leader_id')
            ->join('m_proyek as proyek', 'leader.proyek_id', '=', 'proyek.proyek_id')
            ->select(
                'dosen.dosen_id',
                'dosen.nama_dosen',
                'dosen.nidn_dosen',
                'user.email',
                'proyek.proyek_id',
                'proyek.nama_proyek',
                'proyek.status_proyek',
                DB::raw("'Project Leader' as role_type"),
                'proyek.tanggal_mulai',
                'proyek.tanggal_selesai'
            )
            ->where('leader.leader_type', 'Dosen')
            ->where('proyek.status_proyek', 'In Progress')
            ->whereNull('dosen.deleted_at')
            ->whereNull('leader.deleted_at')
            ->whereNull('proyek.deleted_at');

        // Searching Partisipasi Dosen 
        if ($searchPartisipasi) {
            $dosenLeaderQuery->where(function($q) use ($searchPartisipasi) {
                $q->where('dosen.nama_dosen', 'like', "%$searchPartisipasi%")
                ->orWhere('dosen.nidn_dosen', 'like', "%$searchPartisipasi%")
                ->orWhere('user.email', 'like', "%$searchPartisipasi%")
                ->orWhere('proyek.nama_proyek', 'like', "%$searchPartisipasi%");
            });
        }

        // Query untuk mendapatkan dosen yang berperan sebagai project member
        $dosenMemberQuery = DB::table('d_dosen as dosen')
            ->join('d_user as user', 'dosen.user_id', '=', 'user.user_id')
            ->join('t_project_member_dosen as member', 'dosen.dosen_id', '=', 'member.dosen_id')
            ->join('m_proyek as proyek', 'member.proyek_id', '=', 'proyek.proyek_id')
            ->select(
                'dosen.dosen_id',
                'dosen.nama_dosen',
                'dosen.nidn_dosen',
                'user.email',
                'proyek.proyek_id',
                'proyek.nama_proyek',
                'proyek.status_proyek',
                DB::raw("'Anggota' as role_type"),
                'proyek.tanggal_mulai',
                'proyek.tanggal_selesai'
            )
            ->where('proyek.status_proyek', 'In Progress')
            ->whereNull('dosen.deleted_at')
            ->whereNull('member.deleted_at')
            ->whereNull('proyek.deleted_at');

        // Searching Partisipasi Dosen
        if ($searchPartisipasi) {
            $dosenMemberQuery->where(function($q) use ($searchPartisipasi) {
                $q->where('dosen.nama_dosen', 'like', "%$searchPartisipasi%")
                ->orWhere('dosen.nidn_dosen', 'like', "%$searchPartisipasi%")
                ->orWhere('user.email', 'like', "%$searchPartisipasi%")
                ->orWhere('proyek.nama_proyek', 'like', "%$searchPartisipasi%");
            });
        }

        // Collect data dosen yang berperan sebagai leader dan member
        $leaderResults = $dosenLeaderQuery->get();
        $memberResults = $dosenMemberQuery->get();
        
        // Gabungin data dosen leader dan member
        $allResults = $leaderResults->concat($memberResults)
            ->sortBy('nama_dosen')
            ->sortByDesc('role_type'); // Project Leader dulu, baru Anggota

        // Manual pagination untuk collection
        $perPage = 5;
        $currentPage = request()->get('partisipasi_page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $paginatedResults = $allResults->slice($offset, $perPage)->values();
        
        // Buat custom pagination
        $partisipasiDosen = new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedResults,
            $allResults->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'partisipasi_page',
            ]
        );

        return $partisipasiDosen;
    }

    // PERBAIKAN: Method untuk get partisipasi profesional aktif proyek
    private function getPartisipasiProfesionalAktifProyek($searchPartisipasi = null)
    {
        // Query untuk mendapatkan profesional yang berperan sebagai project leader
        $profesionalLeaderQuery = DB::table('d_profesional as profesional')
            ->join('d_user as user', 'profesional.user_id', '=', 'user.user_id')
            ->join('t_project_leader as leader', 'profesional.profesional_id', '=', 'leader.leader_id')
            ->join('m_proyek as proyek', 'leader.proyek_id', '=', 'proyek.proyek_id')
            ->select(
                'profesional.profesional_id',
                'profesional.nama_profesional',
                'user.email',
                'proyek.proyek_id',
                'proyek.nama_proyek',
                'proyek.status_proyek',
                DB::raw("'Project Leader' as role_type"),
                'proyek.tanggal_mulai',
                'proyek.tanggal_selesai'
            )
            ->where('leader.leader_type', 'Profesional')
            ->where('proyek.status_proyek', 'In Progress')
            ->whereNull('profesional.deleted_at')
            ->whereNull('leader.deleted_at')
            ->whereNull('proyek.deleted_at');

        if ($searchPartisipasi) {
            $profesionalLeaderQuery->where(function($q) use ($searchPartisipasi) {
                $q->where('profesional.nama_profesional', 'like', "%$searchPartisipasi%")
                ->orWhere('user.email', 'like', "%$searchPartisipasi%")
                ->orWhere('proyek.nama_proyek', 'like', "%$searchPartisipasi%");
            });
        }

        // Query untuk mendapatkan profesional yang berperan sebagai project member
        $profesionalMemberQuery = DB::table('d_profesional as profesional')
            ->join('d_user as user', 'profesional.user_id', '=', 'user.user_id')
            ->join('t_project_member_profesional as member', 'profesional.profesional_id', '=', 'member.profesional_id')
            ->join('m_proyek as proyek', 'member.proyek_id', '=', 'proyek.proyek_id')
            ->select(
                'profesional.profesional_id',
                'profesional.nama_profesional',
                'user.email',
                'proyek.proyek_id',
                'proyek.nama_proyek',
                'proyek.status_proyek',
                DB::raw("'Anggota' as role_type"),
                'proyek.tanggal_mulai',
                'proyek.tanggal_selesai'
            )
            ->where('proyek.status_proyek', 'In Progress')
            ->whereNull('profesional.deleted_at')
            ->whereNull('member.deleted_at')
            ->whereNull('proyek.deleted_at');

        if ($searchPartisipasi) {
            $profesionalMemberQuery->where(function($q) use ($searchPartisipasi) {
                $q->where('profesional.nama_profesional', 'like', "%$searchPartisipasi%")
                ->orWhere('user.email', 'like', "%$searchPartisipasi%")
                ->orWhere('proyek.nama_proyek', 'like', "%$searchPartisipasi%");
            });
        }

        $leaderResults = $profesionalLeaderQuery->get();
        $memberResults = $profesionalMemberQuery->get();
        
        $allResults = $leaderResults->concat($memberResults)
            ->sortBy('nama_profesional')
            ->sortByDesc('role_type');

        $perPage = 5;
        $currentPage = request()->get('partisipasi_page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $paginatedResults = $allResults->slice($offset, $perPage)->values();
        
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedResults,
            $allResults->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'partisipasi_page',
            ]
        );
    }

    // PERBAIKAN: Method untuk get partisipasi mahasiswa aktif proyek
    private function getPartisipasiMahasiswaAktifProyek($searchPartisipasi = null)
    {
        // Query untuk mendapatkan mahasiswa yang berperan sebagai project member
        $mahasiswaMemberQuery = DB::table('d_mahasiswa as mahasiswa')
            ->join('d_user as user', 'mahasiswa.user_id', '=', 'user.user_id')
            ->join('t_project_member_mahasiswa as member', 'mahasiswa.mahasiswa_id', '=', 'member.mahasiswa_id')
            ->join('m_proyek as proyek', 'member.proyek_id', '=', 'proyek.proyek_id')
            ->select(
                'mahasiswa.mahasiswa_id',
                'mahasiswa.nama_mahasiswa',
                'mahasiswa.nim_mahasiswa',
                'user.email',
                'proyek.proyek_id',
                'proyek.nama_proyek',
                'proyek.status_proyek',
                DB::raw("'Anggota' as role_type"),
                'proyek.tanggal_mulai',
                'proyek.tanggal_selesai'
            )
            ->where('proyek.status_proyek', 'In Progress')
            ->whereNull('mahasiswa.deleted_at')
            ->whereNull('member.deleted_at')
            ->whereNull('proyek.deleted_at');

        if ($searchPartisipasi) {
            $mahasiswaMemberQuery->where(function($q) use ($searchPartisipasi) {
                $q->where('mahasiswa.nama_mahasiswa', 'like', "%$searchPartisipasi%")
                ->orWhere('mahasiswa.nim_mahasiswa', 'like', "%$searchPartisipasi%")
                ->orWhere('user.email', 'like', "%$searchPartisipasi%")
                ->orWhere('proyek.nama_proyek', 'like', "%$searchPartisipasi%");
            });
        }

        $allResults = $mahasiswaMemberQuery->get()
            ->sortBy('nama_mahasiswa');

        $perPage = 5;
        $currentPage = request()->get('partisipasi_page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $paginatedResults = $allResults->slice($offset, $perPage)->values();
        
        return new \Illuminate\Pagination\LengthAwarePaginator(
            $paginatedResults,
            $allResults->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'partisipasi_page',
            ]
        );
    }
}