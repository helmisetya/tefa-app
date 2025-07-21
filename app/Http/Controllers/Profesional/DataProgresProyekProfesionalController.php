<?php

namespace App\Http\Controllers\Profesional;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DataProgresProyekProfesionalController extends Controller
{
    private function checkProfesionalRole($proyekId, $profesionalId)
    {
        $isLeader = DB::table('t_project_leader')
            ->where('proyek_id', $proyekId)
            ->where('leader_type', 'Profesional')
            ->where('leader_id', $profesionalId)
            ->exists();

        $isMember = DB::table('t_project_member_profesional')
            ->where('proyek_id', $proyekId)
            ->where('profesional_id', $profesionalId)
            ->whereNull('deleted_at')
            ->exists();

        return ['isLeader' => $isLeader, 'isMember' => $isMember];
    }

    private function getAssignedName($progres) 
    {
        if (!empty($progres->project_leader_id)) {
            $leader = DB::table('t_project_leader')
                ->where('project_leader_id', $progres->project_leader_id)
                ->whereNull('deleted_at')
                ->first();
                
            if ($leader) {
                if ($leader->leader_type === 'Profesional') {
                    $leaderDetail = DB::table('d_profesional')
                        ->where('profesional_id', $leader->leader_id)
                        ->first();
                    return $leaderDetail ? $leaderDetail->nama_profesional : 'Project Leader';
                } else if ($leader->leader_type === 'Profesional') {
                    $leaderDetail = DB::table('d_profesional')
                        ->where('profesional_id', $leader->leader_id)
                        ->first();
                    return $leaderDetail ? $leaderDetail->nama_profesional : 'Project Leader';
                } else {
                    return 'Project Leader';
                }
            }
        } 
        else if (!empty($progres->project_member_profesional_id)) {
            $profesional = DB::table('t_project_member_profesional')
                ->join('d_profesional', 't_project_member_dosen.profesional_id', '=', 'd_profesional.profesional_id')
                ->where('t_project_member_dosen.project_member_profesional_id', $progres->project_member_profesional_id)
                ->select('d_dosen.nama_profesional')
                ->first();
            
            return $profesional ? $profesional->nama_profesional : 'Unknown Profesional';
        } 
        else if (!empty($progres->project_member_profesional_id)) {
            $profesional = DB::table('t_project_member_profesional')
                ->join('d_profesional', 't_project_member_profesional.profesional_id', '=', 'd_profesional.profesional_id')
                ->where('t_project_member_profesional.project_member_profesional_id', $progres->project_member_profesional_id)
                ->select('d_profesional.nama_profesional')
                ->first();
            
            return $profesional ? $profesional->nama_profesional : 'Unknown Profesional';
        } 
        else if (!empty($progres->project_member_mahasiswa_id)) {
            $mahasiswa = DB::table('t_project_member_mahasiswa')
                ->join('d_mahasiswa', 't_project_member_mahasiswa.mahasiswa_id', '=', 'd_mahasiswa.mahasiswa_id')
                ->where('t_project_member_mahasiswa.project_member_mahasiswa_id', $progres->project_member_mahasiswa_id)
                ->select('d_mahasiswa.nama_mahasiswa')
                ->first();
            
            return $mahasiswa ? $mahasiswa->nama_mahasiswa : 'Unknown Mahasiswa';
        } 
        
        return 'Not Assigned';
    }

    private function validateProgressDates(Request $request, $proyekId)
    {
        $proyek = DB::table('m_proyek')
            ->where('proyek_id', $proyekId)
            ->first();
            
        if (!$proyek) {
            return ['success' => false, 'message' => 'Proyek tidak ditemukan'];
        }
        
        $errors = [];
        
        if ($request->status_progres === 'In Progress') {
            if (empty($request->tanggal_mulai_progres)) {
                $errors['tanggal_mulai_progres'] = ['Tanggal mulai harus diisi untuk status In Progress'];
            }
            if (empty($request->tanggal_selesai_progres)) {
                $errors['tanggal_selesai_progres'] = ['Tanggal selesai harus diisi untuk status In Progress'];
            }
        }
        
        // Validate with project date range
        if ($request->tanggal_mulai_progres || $request->tanggal_selesai_progres) {
            $proyekMulai = Carbon::parse($proyek->tanggal_mulai);
            $proyekSelesai = Carbon::parse($proyek->tanggal_selesai);
            
            if ($request->tanggal_mulai_progres) {
                $tanggalMulai = Carbon::parse($request->tanggal_mulai_progres);
                
                if ($tanggalMulai->lt($proyekMulai)) {
                    $errors['tanggal_mulai_progres'] = ['Tanggal mulai tidak boleh sebelum tanggal mulai proyek (' . $proyekMulai->format('d-m-Y') . ')'];
                }
                
                if ($tanggalMulai->gt($proyekSelesai)) {
                    $errors['tanggal_mulai_progres'] = ['Tanggal mulai tidak boleh setelah tanggal selesai proyek (' . $proyekSelesai->format('d-m-Y') . ')'];
                }
            }
            
            if ($request->tanggal_selesai_progres) {
                $tanggalSelesai = Carbon::parse($request->tanggal_selesai_progres);
                
                if ($tanggalSelesai->lt($proyekMulai)) {
                    $errors['tanggal_selesai_progres'] = ['Tanggal selesai tidak boleh sebelum tanggal mulai proyek (' . $proyekMulai->format('d-m-Y') . ')'];
                }
                
                if ($tanggalSelesai->gt($proyekSelesai)) {
                    $errors['tanggal_selesai_progres'] = ['Tanggal selesai tidak boleh setelah tanggal selesai proyek (' . $proyekSelesai->format('d-m-Y') . ')'];
                }
            }
            
            if ($request->tanggal_mulai_progres && $request->tanggal_selesai_progres) {
                $tanggalMulai = Carbon::parse($request->tanggal_mulai_progres);
                $tanggalSelesai = Carbon::parse($request->tanggal_selesai_progres);
                
                if ($tanggalMulai->gt($tanggalSelesai)) {
                    $errors['tanggal_selesai_progres'] = ['Tanggal selesai tidak boleh sebelum tanggal mulai'];
                }
            }
        }
        
        return ['success' => empty($errors), 'errors' => $errors];
    }

    private function validateStatusConsistency(Request $request, $progresId = null)
    {
        $errors = [];
        $status = $request->input('status_progres');
        $persentase = intval($request->input('persentase_progres', 0));
        
        // Get existing sub progres if this is an update
        $existingSubProgres = [];
        if ($progresId) {
            $existingSubProgres = DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $progresId)
                ->whereNull('deleted_at')
                ->get();
        }
        
        // Get sub progres data from request
        $subProgresData = [];
        if ($request->has('sub_progres_data')) {
            $subProgresData = json_decode($request->input('sub_progres_data'), true) ?: [];
        }
        
        // Determine if we have sub progres
        $hasSubProgres = !empty($subProgresData) || !empty($existingSubProgres);
        $totalSubProgres = 0;
        
        if (!empty($subProgresData)) {
            $totalSubProgres = collect($subProgresData)->sum('persentase_sub_progres');
        } elseif (!empty($existingSubProgres)) {
            $totalSubProgres = $existingSubProgres->sum('persentase_sub_progres');
        }
        
        // Validasi berdasarkan status
        switch ($status) {
            case 'To Do':
                if ($hasSubProgres && !empty($subProgresData)) {
                    $errors['status_progres'] = ['Status "To Do" tidak dapat memiliki detail progres. Hapus semua detail progres terlebih dahulu.'];
                } elseif ($persentase != 0) {
                    $errors['persentase_progres'] = ['Status "To Do" harus memiliki persentase 0%'];
                }
                break;
                
            case 'In Progress':
                if ($hasSubProgres) {
                    if ($totalSubProgres > 100) {
                        $errors['sub_progres'] = ["Total detail progres ({$totalSubProgres}%) melebihi 100%. Kurangi persentase beberapa detail progres."];
                    } else {
                        // Auto-update persentase dengan total sub progres
                        $request->merge(['persentase_progres' => $totalSubProgres]);
                    }
                } else {
                    if ($persentase <= 0 || $persentase >= 100) {
                        $errors['persentase_progres'] = ['Status "In Progress" harus memiliki persentase antara 1-99%'];
                    }
                }
                break;
                
            case 'Done':
                if ($hasSubProgres) {
                    if ($totalSubProgres != 100) {
                        $errors['status_progres'] = ["Tidak dapat mengubah status ke 'Done'. Total detail progres adalah {$totalSubProgres}%, harus 100%."];
                    } else {
                        // Auto-update persentase dengan total sub progres
                        $request->merge(['persentase_progres' => 100]);
                    }
                } else {
                    if ($persentase != 100) {
                        $errors['persentase_progres'] = ['Status "Done" harus memiliki persentase 100%'];
                    }
                }
                break;
        }
        
        return ['success' => empty($errors), 'errors' => $errors];
    }

    private function prepareAssignmentData(Request $request)
    {
        $data = [
            'project_leader_id' => null,
            'project_member_dosen_id' => null,
            'project_member_profesional_id' => null,
            'project_member_mahasiswa_id' => null,
        ];
        
        if ($request->has('assigned_type') && !empty($request->assigned_to)) {
            switch ($request->assigned_type) {
                case 'leader':
                    $data['project_leader_id'] = $request->assigned_to;
                    break;
                case 'dosen':
                    $data['project_member_dosen_id'] = $request->assigned_to;
                    break;
                case 'profesional':
                    $data['project_member_profesional_id'] = $request->assigned_to;
                    break;
                case 'mahasiswa':
                    $data['project_member_mahasiswa_id'] = $request->assigned_to;
                    break;
            }
        }
        
        return $data;
    }

    private function prepareDateData(Request $request, $progres = null)
    {
        $data = [
            'tanggal_mulai_progres' => null,
            'tanggal_selesai_progres' => null,
        ];
        
        if ($request->status_progres === 'In Progress') {
            $data['tanggal_mulai_progres'] = $request->tanggal_mulai_progres ?: null;
            $data['tanggal_selesai_progres'] = $request->tanggal_selesai_progres ?: null;
        } else {
            // Preserve existing dates if not In Progress
            if ($progres) {
                $data['tanggal_mulai_progres'] = $progres->tanggal_mulai_progres;
                $data['tanggal_selesai_progres'] = $progres->tanggal_selesai_progres;
            }
        }
        
        return $data;
    }

    
    // =================== EXISTING METHODS (ENHANCED) ===================

    public function getTeamMembers($proyekId)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
                ], 401);
            }

            // Check role dosen dalam proyek
            $roleCheck = $this->checkProfesionalRole($proyekId, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Check if project exists
            $proyek = DB::table('m_proyek')
                ->where('proyek_id', $proyekId)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$proyek) {
                return response()->json([
                    'success' => false,
                    'message' => 'Proyek tidak ditemukan'
                ], 404);
            }
            
            // Get project leader
            $leader = DB::table('t_project_leader')
                ->where('proyek_id', $proyekId)
                ->whereNull('deleted_at')
                ->first();
                
            $leaderDetail = null;
                
            if ($leader) {
                if ($leader->leader_type === 'Dosen') {
                    $leaderDetail = DB::table('d_dosen')
                        ->where('dosen_id', $leader->leader_id)
                        ->select(
                            'dosen_id',
                            DB::raw("'{$leader->project_leader_id}' as project_leader_id"),
                            'nama_dosen as nama'
                        )
                        ->first();
                } else if ($leader->leader_type === 'Profesional') {
                    $leaderDetail = DB::table('d_profesional')
                        ->where('profesional_id', $leader->leader_id)
                        ->select(
                            'profesional_id',
                            DB::raw("'{$leader->project_leader_id}' as project_leader_id"),
                            'nama_profesional as nama'
                        )
                        ->first();
                }
            }
            
            $dosenMembers = DB::table('t_project_member_dosen')
                ->join('d_dosen', 't_project_member_dosen.dosen_id', '=', 'd_dosen.dosen_id')
                ->where('t_project_member_dosen.proyek_id', $proyekId)
                ->whereNull('t_project_member_dosen.deleted_at')
                ->select(
                    't_project_member_dosen.project_member_dosen_id',
                    'd_dosen.dosen_id',
                    'd_dosen.nama_dosen'
                )
                ->get();
                
            $profesionalMembers = DB::table('t_project_member_profesional')
                ->join('d_profesional', 't_project_member_profesional.profesional_id', '=', 'd_profesional.profesional_id')
                ->where('t_project_member_profesional.proyek_id', $proyekId)
                ->whereNull('t_project_member_profesional.deleted_at')
                ->select(
                    't_project_member_profesional.project_member_profesional_id',
                    'd_profesional.profesional_id',
                    'd_profesional.nama_profesional'
                )
                ->get();
                
            $mahasiswaMembers = DB::table('t_project_member_mahasiswa')
                ->join('d_mahasiswa', 't_project_member_mahasiswa.mahasiswa_id', '=', 'd_mahasiswa.mahasiswa_id')
                ->where('t_project_member_mahasiswa.proyek_id', $proyekId)
                ->whereNull('t_project_member_mahasiswa.deleted_at')
                ->select(
                    't_project_member_mahasiswa.project_member_mahasiswa_id',
                    'd_mahasiswa.mahasiswa_id',
                    'd_mahasiswa.nama_mahasiswa'
                )
                ->get();
            
                
            return response()->json([
                'success' => true,
                'isLeader' => $roleCheck['isLeader'],
                'isMember' => $roleCheck['isMember'],
                'proyek' => $proyek, 
                'data' => [
                    'leader' => $leaderDetail,
                    'dosen' => $dosenMembers,
                    'profesional' => $profesionalMembers,
                    'mahasiswa' => $mahasiswaMembers
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data tim: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getProgresByProyek($id, Request $request){
        $profesionalId = session('profesional_id');
        
        if (!$profesionalId) {
            return redirect()->route('profesional.dashboard')->with('error', 'Data profesional tidak ditemukan');
        }
        
        $profesionalInfo = DB::table('d_profesional')
            ->where('profesional_id', $profesionalId)
            ->select('profesional_id', 'nama_profesional')
            ->first();

        // Check role profesional dalam proyek
        $roleCheck = $this->checkProfesionalRole($id, $profesionalId);
        
        if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
            return redirect()->route('profesional.dataProyek')->with('error', 'Anda tidak memiliki akses ke proyek ini');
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
            return redirect()->route('profesional.dataProyek')->with('error', 'Data proyek tidak ditemukan.');
        }
        
        // Get search parameter
        $search = $request->input('search');
        $perPageProgresProyek = $request->input('per_page_progres_proyek', 3);
        $page = $request->input('page', 1);
        
        // Enhanced query dengan JOIN untuk search assignee names
        $query = DB::table('t_progres_proyek')
            ->where('t_progres_proyek.proyek_id', $id)
            ->whereNull('t_progres_proyek.deleted_at')
            ->leftJoin('t_project_leader', 't_progres_proyek.project_leader_id', '=', 't_project_leader.project_leader_id')
            ->leftJoin('d_dosen as leader_dosen', function($join) {
                $join->on('t_project_leader.leader_id', '=', 'leader_dosen.dosen_id')
                    ->where('t_project_leader.leader_type', '=', 'Dosen');
            })
            ->leftJoin('d_profesional as leader_profesional', function($join) {
                $join->on('t_project_leader.leader_id', '=', 'leader_profesional.profesional_id')
                    ->where('t_project_leader.leader_type', '=', 'Profesional');
            })
            ->leftJoin('t_project_member_dosen', 't_progres_proyek.project_member_dosen_id', '=', 't_project_member_dosen.project_member_dosen_id')
            ->leftJoin('d_dosen as member_dosen', 't_project_member_dosen.dosen_id', '=', 'member_dosen.dosen_id')
            ->leftJoin('t_project_member_profesional', 't_progres_proyek.project_member_profesional_id', '=', 't_project_member_profesional.project_member_profesional_id')
            ->leftJoin('d_profesional as member_profesional', 't_project_member_profesional.profesional_id', '=', 'member_profesional.profesional_id')
            ->leftJoin('t_project_member_mahasiswa', 't_progres_proyek.project_member_mahasiswa_id', '=', 't_project_member_mahasiswa.project_member_mahasiswa_id')
            ->leftJoin('d_mahasiswa as member_mahasiswa', 't_project_member_mahasiswa.mahasiswa_id', '=', 'member_mahasiswa.mahasiswa_id')
            ->select(
                't_progres_proyek.*',
                'leader_dosen.nama_dosen as leader_dosen_nama',
                'leader_profesional.nama_profesional as leader_profesional_nama',
                'member_dosen.nama_dosen as member_dosen_nama',
                'member_profesional.nama_profesional as member_profesional_nama',
                'member_mahasiswa.nama_mahasiswa as member_mahasiswa_nama'
            );
        
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('t_progres_proyek.nama_progres', 'like', "%{$search}%")
                ->orWhere('t_progres_proyek.deskripsi_progres', 'like', "%{$search}%")
                ->orWhere('leader_dosen.nama_dosen', 'like', "%{$search}%")
                ->orWhere('leader_profesional.nama_profesional', 'like', "%{$search}%")
                ->orWhere('member_dosen.nama_dosen', 'like', "%{$search}%")
                ->orWhere('member_profesional.nama_profesional', 'like', "%{$search}%")
                ->orWhere('member_mahasiswa.nama_mahasiswa', 'like', "%{$search}%");
            });
        }
        
        // Pagination
        $progres = $query->orderBy('t_progres_proyek.created_at', 'asc')
            ->paginate($perPageProgresProyek, ['*'], 'page', $page);
        
        // Get current dosen member ID for permission checking
        $currentProfesionalMemberId = null;
        $currentLeaderId = null;
        
        if (!$roleCheck['isLeader']) {
            $currentProfesionalMemberId = DB::table('t_project_member_profesional')
                ->where('proyek_id', $id)
                ->where('profesional_id', $profesionalId)
                ->whereNull('deleted_at')
                ->value('project_member_profesional_id');
        }
        
        if ($roleCheck['isLeader']) {
            $currentLeaderId = DB::table('t_project_leader')
                ->where('proyek_id', $id)
                ->where('leader_type', 'Profesional')
                ->where('leader_id', $profesionalId)
                ->whereNull('deleted_at')
                ->value('project_leader_id');
        }
        
        // Process each item
        $progres->getCollection()->transform(function ($item) use ($roleCheck, $currentProfesionalMemberId, $currentLeaderId, $profesionalId) {
        // Get assigned name from JOIN data
        $item->assigned_name = $this->getAssignedNameFromJoinData($item);
        
        // Enhanced permission logic for dosen
        $isAssignedToCurrentUser = false;
        $isCreatedByCurrentUser = ($item->created_by == $profesionalId);
        
        // Check if this progress is assigned to current user
        if ($roleCheck['isLeader'] && $item->project_leader_id === $currentLeaderId) {
            $isAssignedToCurrentUser = true;
        } elseif (!$roleCheck['isLeader'] && $item->project_member_profesional_id === $currentProfesionalMemberId) {
            $isAssignedToCurrentUser = true;
        }
        
        // 🔐 UPDATED PERMISSION LOGIC
        if ($roleCheck['isLeader']) {
            // ✅ Project Leader: Full access with restriction on assigned tasks
            $item->can_edit = true;
            $item->can_view_detail = true;
            $item->action_type = 'edit'; // Icon pensil untuk edit
            
            // Leader can delete everything EXCEPT tasks assigned to themselves
            if ($isAssignedToCurrentUser) {
                $item->can_delete = false; // ❌ Cannot delete tasks assigned to themselves
                $item->delete_restriction_reason = 'assigned_to_leader';
            } else {
                $item->can_delete = true;  // ✅ Can delete others' tasks
            }
        } else {
            // 👥 Member: View only access
            $item->can_edit = false;        // ❌ Cannot edit
            $item->can_delete = false;      // ❌ Cannot delete  
            $item->can_view_detail = true;  // ✅ Can view details
            $item->action_type = 'view';    // Icon mata untuk view only
        }
        
        // Additional flags for frontend
        $item->is_assigned_to_me = $isAssignedToCurrentUser;
        $item->is_created_by_me = $isCreatedByCurrentUser;
        $item->user_role = $roleCheck['isLeader'] ? 'leader' : 'member';
        
        // Unset kolom tambahan yang tidak diperlukan di frontend
        unset($item->leader_dosen_nama);
        unset($item->leader_profesional_nama);
        unset($item->member_dosen_nama);
        unset($item->member_profesional_nama);
        unset($item->member_mahasiswa_nama);
        
        // Check if task is overdue
        $item->is_overdue = false;
        if ($item->status_progres === 'In Progress' && $item->tanggal_selesai_progres) {
            $currentDate = Carbon::now();
            $endDate = Carbon::parse($item->tanggal_selesai_progres);
            $item->is_overdue = $currentDate->gt($endDate);
        }
        return $item;
        });

        $paginationHtml = ''; 
        if($progres->hasPages()) {
            $paginationHtml = view('vendor.pagination.custom', [
                'paginator' => $progres,
                'elements' => $progres->links()->elements,
            ])->render();
        }
        
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'isLeader' => $roleCheck['isLeader'],
                'isMember' => $roleCheck['isMember'],
                'currentDosenMemberId' => $currentProfesionalMemberId,
                'currentLeaderId' => $currentLeaderId,
                'data' => $progres->items(),
                'proyek' => $proyek,
                'pagination' => [
                    'current_page' => $progres->currentPage(),
                    'per_page_progres_proyek' => $perPageProgresProyek,
                    'total' => $progres->total(),
                    'last_page' => $progres->lastPage(),
                    'html' => $paginationHtml
                ]
            ]);
        }
        
        return view('pages.Dosen.DataProyek.data_progres_proyek', [
            'proyek' => $proyek,
            'progres' => $progres,
            'search' => $search,
            'profesionalInfo' => $profesionalInfo,
            'isLeader' => $roleCheck['isLeader'],
            'isMember' => $roleCheck['isMember'],
            'currentProfesionalMemberId' => $currentProfesionalMemberId, 
            'currentLeaderId' => $currentLeaderId,
        ]);
    }

    private function getAssignedNameFromJoinData($item)
    {
        if (!empty($item->project_leader_id)) {
            if (!empty($item->leader_dosen_nama)) {
                return $item->leader_dosen_nama;
            } elseif (!empty($item->leader_profesional_nama)) {
                return $item->leader_profesional_nama;
            } else {
                return 'Project Leader';
            }
        } 
        elseif (!empty($item->project_member_dosen_id) && !empty($item->member_dosen_nama)) {
            return $item->member_dosen_nama;
        } 
        elseif (!empty($item->project_member_profesional_id) && !empty($item->member_profesional_nama)) {
            return $item->member_profesional_nama;
        } 
        elseif (!empty($item->project_member_mahasiswa_id) && !empty($item->member_mahasiswa_nama)) {
            return $item->member_mahasiswa_nama;
        }
        
        return 'Not Assigned';
    }

    // =================== SUB PROGRES METHODS ===================

    public function getSubProgres($progresId)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
                ], 401);
            }

            // Check if progres exists and user has access
            $progres = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $progresId)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data progres tidak ditemukan'
                ], 404);
            }

            // Check role dosen dalam proyek
            $roleCheck = $this->checkProfesionalRole($progres->proyek_id, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $progresId)
                ->whereNull('deleted_at')
                ->orderBy('created_at', 'asc')
                ->get();
                
            return response()->json([
                'success' => true,
                'data' => $subProgres
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data detail progres: ' . $e->getMessage()
            ], 500);
        }
    }

    private function updateSubProgresData($progresId, $subProgresData)
    {
        // Get existing sub progres
        $existingSubProgres = DB::table('t_sub_progres_proyek')
            ->where('progres_proyek_id', $progresId)
            ->whereNull('deleted_at')
            ->pluck('sub_progres_proyek_id')
            ->toArray();
        
        $processedIds = [];
        
        // Process each sub progres
        foreach ($subProgresData as $subProgres) {
            if (isset($subProgres['sub_progres_proyek_id']) && !str_starts_with($subProgres['temp_id'] ?? '', 'temp_')) {
                // Update existing
                $subProgresId = $subProgres['sub_progres_proyek_id'];
                DB::table('t_sub_progres_proyek')
                    ->where('sub_progres_proyek_id', $subProgresId)
                    ->update([
                        'nama_sub_progres' => $subProgres['nama_sub_progres'],
                        'deskripsi_sub_progres' => $subProgres['deskripsi_sub_progres'] ?? null,
                        'persentase_sub_progres' => intval($subProgres['persentase_sub_progres']),
                        'updated_at' => Carbon::now(),
                        'updated_by' => session('profesional_id')
                    ]);
                $processedIds[] = $subProgresId;
            } else {
                // Create new
                $subProgresId = (string) Str::uuid();
                DB::table('t_sub_progres_proyek')->insert([
                    'sub_progres_proyek_id' => $subProgresId,
                    'progres_proyek_id' => $progresId,
                    'nama_sub_progres' => $subProgres['nama_sub_progres'],
                    'deskripsi_sub_progres' => $subProgres['deskripsi_sub_progres'] ?? null,
                    'persentase_sub_progres' => intval($subProgres['persentase_sub_progres']),
                    'created_at' => Carbon::now(),
                    'created_by' => session('profesional_id')
                ]);
                $processedIds[] = $subProgresId;
            }
        }
        
        // Soft delete removed sub progres
        $toDelete = array_diff($existingSubProgres, $processedIds);
        if (!empty($toDelete)) {
            DB::table('t_sub_progres_proyek')
                ->whereIn('sub_progres_proyek_id', $toDelete)
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => session('profesional_id')
                ]);
        }
    }

    // =================== ENHANCED UPDATE METHOD ===================
    public function updateProgresProyek($id, Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dosen tidak ditemukan'
                ], 401);
            }

            // Check if record exists
            $progres = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data progres tidak ditemukan'
                ], 404);
            }

            // Check role dosen dalam proyek
            $roleCheck = $this->checkProfesionalRole($progres->proyek_id, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Enhanced permission checking
            $currentProfesionalMemberId = null;
            $currentLeaderId = null;
            
            if (!$roleCheck['isLeader']) {
                $currentProfesionalMemberId = DB::table('t_project_member_profesional')
                    ->where('proyek_id', $progres->proyek_id)
                    ->where('profesional_id', $profesionalId)
                    ->whereNull('deleted_at')
                    ->value('project_member_profesional_id');
            }
            
            if ($roleCheck['isLeader']) {
                $currentLeaderId = DB::table('t_project_leader')
                    ->where('proyek_id', $progres->proyek_id)
                    ->where('leader_type', 'Profesional')
                    ->where('leader_id', $profesionalId)
                    ->whereNull('deleted_at')
                    ->value('project_leader_id');
            }

            // Check if user can edit this progress
            $canEditThisProgress = false;
            
            if ($roleCheck['isLeader']) {
                $canEditThisProgress = true;
            } else {
                // Member can edit only if assigned to them
                if (($progres->project_member_profesional_id === $currentProfesionalMemberId) ||
                    ($progres->project_leader_id === $currentLeaderId)) {
                    $canEditThisProgress = true;
                }
            }
                                
            if (!$canEditThisProgress) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak untuk mengedit progres ini'
                ], 403);
            }

            // Validate status consistency with sub progres
            $statusValidation = $this->validateStatusConsistency($request, $id);
            if (!$statusValidation['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi status gagal',
                    'errors' => $statusValidation['errors']
                ], 422);
            }

            // Validate dates
            $dateValidation = $this->validateProgressDates($request, $progres->proyek_id);
            if (!$dateValidation['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi tanggal gagal',
                    'errors' => $dateValidation['errors']
                ], 422);
            }

            $isCreatedByCurrentUser = ($progres->created_by == $profesionalId);

            // Different validation rules based on role and creation status
            if ($roleCheck['isLeader']) {
                $validator = Validator::make($request->all(), [
                    'nama_progres' => 'required|string|max:255',
                    'status_progres' => 'required|in:To Do,In Progress,Done',
                    'persentase_progres' => 'required|integer|min:0|max:100',
                    'deskripsi_progres' => 'nullable|string',
                    'tanggal_mulai_progres' => 'nullable|date',
                    'tanggal_selesai_progres' => 'nullable|date|after_or_equal:tanggal_mulai_progres',
                    'assigned_to' => 'nullable|string',
                    'assigned_type' => 'nullable|in:leader,dosen,profesional,mahasiswa',
                ]);
            } else {
                $rules = [
                    'status_progres' => 'required|in:To Do,In Progress,Done',
                    'persentase_progres' => 'required|integer|min:0|max:100',
                    'deskripsi_progres' => 'nullable|string',
                    'tanggal_mulai_progres' => 'nullable|date',
                    'tanggal_selesai_progres' => 'nullable|date|after_or_equal:tanggal_mulai_progres',
                ];
                
                if ($isCreatedByCurrentUser) {
                    $rules['nama_progres'] = 'required|string|max:255';
                }
                
                $validator = Validator::make($request->all(), $rules);
            }
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Prepare update data based on role
            $updateData = [
                'status_progres' => $request->status_progres,
                'persentase_progres' => $request->persentase_progres,
                'deskripsi_progres' => $request->deskripsi_progres,
                'updated_at' => Carbon::now(),
                'updated_by' => $profesionalId
            ];
            
            // Add name if allowed
            if ($roleCheck['isLeader'] || $isCreatedByCurrentUser) {
                $updateData['nama_progres'] = $request->nama_progres;
            }
            
            // Handle dates
            $dateData = $this->prepareDateData($request, $progres);
            $updateData = array_merge($updateData, $dateData);
            
            // Handle assignment (only for leaders)
            if ($roleCheck['isLeader']) {
                $assignmentData = $this->prepareAssignmentData($request);
                $updateData = array_merge($updateData, $assignmentData);
                $updateData['assigned_to'] = $request->assigned_to;
            }
            
            // Update the record
            DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->update($updateData);
                
            return response()->json([
                'success' => true,
                'message' => 'Data progres berhasil diperbarui',
                'data' => [
                    'progres_id' => $id
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateWithSubProgres($id, Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dosen tidak ditemukan'
                ], 401);
            }

            DB::beginTransaction();
            
            // Validate sub progres data
            $subProgresData = json_decode($request->input('sub_progres_data'), true);
            if (!is_array($subProgresData)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data detail progres tidak valid'
                ], 422);
            }
            
            // Validate each sub progres
            foreach ($subProgresData as $index => $subProgres) {
                if (empty($subProgres['nama_sub_progres'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Nama detail progres ke-" . ($index + 1) . " tidak boleh kosong"
                    ], 422);
                }
                
                $persentase = intval($subProgres['persentase_sub_progres'] ?? 0);
                if ($persentase < 0 || $persentase > 100) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Persentase detail progres ke-" . ($index + 1) . " harus antara 0-100%"
                    ], 422);
                }
            }
            
            // Calculate total percentage and validate
            $totalPersentase = collect($subProgresData)->sum('persentase_sub_progres');
            if ($totalPersentase > 100) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Total persentase detail progres ({$totalPersentase}%) tidak boleh melebihi 100%"
                ], 422);
            }
            
            // Update main percentage to match sub progres total
            $request->merge(['persentase_progres' => $totalPersentase]);
            
            // Update main progres
            $updateResult = $this->updateProgresProyek($id, $request);
            if (!$updateResult->getData()->success) {
                DB::rollBack();
                return $updateResult;
            }
            
            // Handle sub progres
            $this->updateSubProgresData($id, $subProgresData);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Data progres dan detail progres berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    // =================== ENHANCED DELETE METHOD ===================
    public function deleteDataProgresProyek($id)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dosen tidak ditemukan'
                ], 401);
            }

            DB::beginTransaction();

            // Check if progres exists
            $progres = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progres) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data progres tidak ditemukan'
                ], 404);
            }

            // Check role dosen dalam proyek
            $roleCheck = $this->checkProfesionalRole($progres->proyek_id, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Enhanced delete permission checking
            $canDelete = false;
            
            if ($roleCheck['isLeader']) {
                $canDelete = true; // Leader can delete any progress
            } else {
                // Member can only delete if it's assigned to them AND they created it
                $currentProfesionalMemberId = DB::table('t_project_member_profesional')
                    ->where('proyek_id', $progres->proyek_id)
                    ->where('profesional_id', $profesionalId)
                    ->whereNull('deleted_at')
                    ->value('project_member_profesional_id');
                
                if ($progres->project_member_profesional_id === $currentProfesionalMemberId && 
                    $progres->created_by == $profesionalId) {
                    $canDelete = true;
                }
            }
            
            if (!$canDelete) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki hak untuk menghapus progres ini'
                ], 403);
            }
            
            // Soft delete sub progres first
            DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => $profesionalId
                ]);
                
            // Soft delete main progres
            DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => $profesionalId
                ]);
                
            DB::commit();
                
            return response()->json([
                'success' => true,
                'message' => 'Data progres dan detail progres berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage(),
            ], 500);
        }
    }


        // =================== ENHANCED GET DETAIL METHOD ===================

    public function getProgresDetail($id, Request $request = null)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dosen tidak ditemukan'
                ], 401);
            }

            // Find the progress record
            $progres = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data progres tidak ditemukan'
                ], 404);
            }

            // Check role dosen dalam proyek
            $roleCheck = $this->checkProfesionalRole($progres->proyek_id, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Get current user IDs for permission checking
            $currentProfesionalMemberId = null;
            $currentLeaderId = null;
            
            if (!$roleCheck['isLeader']) {
                $currentProfesionalMemberId = DB::table('t_project_member_profesional')
                    ->where('proyek_id', $progres->proyek_id)
                    ->where('profesional_id', $profesionalId)
                    ->whereNull('deleted_at')
                    ->value('project_member_profesional_id');
            }
            
            if ($roleCheck['isLeader']) {
                $currentLeaderId = DB::table('t_project_leader')
                    ->where('proyek_id', $progres->proyek_id)
                    ->where('leader_type', 'Dosen')
                    ->where('leader_id', $profesionalId)
                    ->whereNull('deleted_at')
                    ->value('project_leader_id');
            }
            
            // Get assigned details
            $assignedName = $this->getAssignedName($progres);
            $assignedType = $this->getAssignedType($progres);
            
            // Determine permissions
            $isCreatedByCurrentUser = ($progres->created_by == $profesionalId);
            $isAssignedAsLeader = (!empty($progres->project_leader_id) && $progres->project_leader_id === $currentLeaderId);
            $isAssignedAsMember = (!empty($progres->project_member_profesional_id) && $progres->project_member_profesional_id === $currentProfesionalMemberId);
            $isAssigned = $isAssignedAsLeader || $isAssignedAsMember;
            
            $canEditThisProgress = false;
            $canDeleteThisProgress = false;
            $editableFields = [];
            $userRole = $roleCheck['isLeader'] ? 'leader' : 'member';
            $viewMode = 'readonly';
            
            if ($roleCheck['isLeader']) {
                $canEditThisProgress = true;
                $viewMode = 'edit';
                
                // Leader can delete everything EXCEPT tasks assigned to themselves
                if ($isAssigned) {
                    $canDeleteThisProgress = false; 
                } else {
                    $canDeleteThisProgress = true;  
                }
            } else {
                $canEditThisProgress = false;
                $canDeleteThisProgress = false;
                $viewMode = 'readonly';
                $editableFields = []; 
            }
            
            // Get project data for date validation
            $proyekData = DB::table('m_proyek')
                ->where('proyek_id', $progres->proyek_id)
                ->select('proyek_id', 'nama_proyek', 'tanggal_mulai', 'tanggal_selesai')
                ->first();
            
            $responseData = [
                'progres_proyek_id' => $progres->progres_proyek_id,
                'proyek_id' => $progres->proyek_id,
                'nama_progres' => $progres->nama_progres ?? '',
                'deskripsi_progres' => $progres->deskripsi_progres ?? '', 
                'status_progres' => $progres->status_progres ?? 'To Do',
                'persentase_progres' => $progres->persentase_progres ?? 0,
                'tanggal_mulai_progres' => $progres->tanggal_mulai_progres,
                'tanggal_selesai_progres' => $progres->tanggal_selesai_progres,
                'assigned_to' => $progres->assigned_to,
                'assigned_name' => $assignedName,
                'assigned_type' => $assignedType,
                'created_by' => $progres->created_by,
                'created_at' => $progres->created_at,
                'updated_at' => $progres->updated_at
            ];
            
            return response()->json([
                'success' => true,
                'isLeader' => $roleCheck['isLeader'],
                'isMember' => $roleCheck['isMember'],
                'userRole' => $userRole, 
                'canEdit' => $canEditThisProgress,
                'canDelete' => $canDeleteThisProgress,
                'editableFields' => $editableFields,
                'viewMode' => $viewMode,
                'isCreatedByCurrentUser' => $isCreatedByCurrentUser,
                'isAssignedToCurrentUser' => $isAssigned,
                'isAssignedFromCoordinator' => !$isCreatedByCurrentUser && $isAssigned, 
                'proyek' => $proyekData,
                'data' => $responseData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data progres: ' . $e->getMessage()
            ], 500);
        }
    }

    private function getAssignedType($progres)
    {
        if (!empty($progres->project_leader_id)) {
            return 'leader';
        } elseif (!empty($progres->project_member_dosen_id)) {
            return 'dosen';
        } elseif (!empty($progres->project_member_profesional_id)) {
            return 'profesional';
        } elseif (!empty($progres->project_member_mahasiswa_id)) {
            return 'mahasiswa';
        }
        return null;
    }

    private function getAssignedToValue($progres)
    {
        if (!empty($progres->project_leader_id)) {
            return $progres->project_leader_id;
        } elseif (!empty($progres->project_member_dosen_id)) {
            return $progres->project_member_dosen_id;
        } elseif (!empty($progres->project_member_profesional_id)) {
            return $progres->project_member_profesional_id;
        } elseif (!empty($progres->project_member_mahasiswa_id)) {
            return $progres->project_member_mahasiswa_id;
        }
        return null;
    }

    public function storeProgresProyek(Request $request)
    {
        // Enhanced store method with sub progres support
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data dosen tidak ditemukan'
                ], 401);
            }

            // Check role and validate status consistency
            $roleCheck = $this->checkProfesionalRole($request->proyek_id, $profesionalId);
            
            if (!$roleCheck['isLeader'] && !$roleCheck['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menambah progres di proyek ini'
                ], 403);
            }


            // Check if single or multiple progres entries
            $isSingle = $request->input('is_single', 1);
            
            if ($isSingle == 1) {
                return $this->storeSingleProgres($request);
            } else {
                return $this->storeMultipleProgres($request);
            }
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function storeSingleProgres(Request $request)
    {
        // Validate single progres entry
        $validator = Validator::make($request->all(), [
            'proyek_id' => 'required|string|exists:m_proyek,proyek_id',
            'nama_progres' => 'required|string|max:255',
            'deskripsi_progres' => 'nullable|string',
            'status_progres' => 'required|in:To Do,In Progress,Done',
            'tanggal_mulai_progres' => 'nullable|date',
            'tanggal_selesai_progres' => 'nullable|date',
            'persentase_progres' => 'required|integer|min:0|max:100',
            'assigned_type' => 'nullable|in:leader,dosen,profesional,mahasiswa',
            'assigned_to' => 'nullable|string',
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }
        
        // Validate status consistency
        $statusValidation = $this->validateStatusConsistency($request);
        if (!$statusValidation['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi status gagal',
                'errors' => $statusValidation['errors']
            ], 422);
        }
        
        // Validate dates
        $dateValidation = $this->validateProgressDates($request, $request->proyek_id);
        if (!$dateValidation['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi tanggal gagal',
                'errors' => $dateValidation['errors']
            ], 422);
        }
        
        // Generate UUID and prepare data
        $progresId = (string) Str::uuid();
        $assignmentData = $this->prepareAssignmentData($request);
        $dateData = $this->prepareDateData($request);
        
        // Insert data
        DB::table('t_progres_proyek')->insert(array_merge([
            'progres_proyek_id' => $progresId,
            'proyek_id' => $request->proyek_id,
            'assigned_to' => $request->assigned_to,
            'nama_progres' => $request->nama_progres,
            'deskripsi_progres' => $request->deskripsi_progres,
            'status_progres' => $request->status_progres,
            'persentase_progres' => $request->persentase_progres,
            'created_at' => Carbon::now(),
            'created_by' => auth()->id(),
        ], $assignmentData, $dateData));
        
        return response()->json([
            'success' => true,
            'message' => 'Data progres berhasil ditambahkan',
            'data' => ['progres_id' => $progresId]
        ]);
    }

    private function storeMultipleProgres(Request $request)
    {
        $progresData = json_decode($request->input('progres_data'), true);
        
        if (empty($progresData) || !is_array($progresData)) {
            return response()->json([
                'success' => false,
                'message' => 'Data progres tidak valid'
            ], 422);
        }
        
        $insertedIds = [];
        $errors = [];
        
        DB::beginTransaction();
        
        foreach ($progresData as $index => $progres) {
            // Create mock request for validation
            $mockRequest = new Request($progres);
            $mockRequest->merge(['proyek_id' => $request->proyek_id]);
            
            // Validate status consistency
            $statusValidation = $this->validateStatusConsistency($mockRequest);
            if (!$statusValidation['success']) {
                $errors[] = "Error pada data ke-" . ($index + 1) . ": " . json_encode($statusValidation['errors']);
                continue;
            }
            
            // Validate dates
            $dateValidation = $this->validateProgressDates($mockRequest, $request->proyek_id);
            if (!$dateValidation['success']) {
                $errors[] = "Error pada data ke-" . ($index + 1) . ": " . json_encode($dateValidation['errors']);
                continue;
            }
            
            try {
                // Generate UUID and prepare data
                $progresId = (string) Str::uuid();
                $assignmentData = $this->prepareAssignmentData($mockRequest);
                $dateData = $this->prepareDateData($mockRequest);
                
                // Insert data
                DB::table('t_progres_proyek')->insert(array_merge([
                    'progres_proyek_id' => $progresId,
                    'proyek_id' => $request->proyek_id,
                    'assigned_to' => $progres['assigned_to'] ?? null,
                    'nama_progres' => $progres['nama_progres'],
                    'deskripsi_progres' => $progres['deskripsi_progres'] ?? null,
                    'status_progres' => $progres['status_progres'],
                    'persentase_progres' => $progres['persentase_progres'],
                    'created_at' => Carbon::now(),
                    'created_by' => auth()->id(),
                ], $assignmentData, $dateData));
                
                $insertedIds[] = $progresId;
                
            } catch (\Exception $e) {
                $errors[] = "Error pada data ke-" . ($index + 1) . ": " . $e->getMessage();
            }
        }
        
        if (count($errors) > 0) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan beberapa data progres',
                'errors' => $errors
            ], 422);
        }
        
        DB::commit();
        
        return response()->json([
            'success' => true,
            'message' => 'Semua data progres berhasil ditambahkan',
            'data' => ['inserted_ids' => $insertedIds]
        ]);
    }
}