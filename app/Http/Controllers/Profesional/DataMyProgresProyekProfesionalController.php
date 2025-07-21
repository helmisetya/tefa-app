<?php

namespace App\Http\Controllers\Profesional;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DataMyProgresProyekProfesionalController extends Controller
{
    private function getProfesionalAssignmentInfo($proyekId, $profesionalId)
    {
        // Cek apakah profesional adalah leader
        $leaderInfo = DB::table('t_project_leader')
            ->where('proyek_id', $proyekId)
            ->where('leader_type', 'Profesional')
            ->where('leader_id', $profesionalId)
            ->whereNull('deleted_at')
            ->first();

        // Cek apakah profesional adalah member
        $memberInfo = DB::table('t_project_member_profesional')
            ->where('proyek_id', $proyekId)
            ->where('profesional_id', $profesionalId)
            ->whereNull('deleted_at')
            ->first();

        return [
            'isLeader' => !is_null($leaderInfo),
            'isMember' => !is_null($memberInfo),
            'leaderInfo' => $leaderInfo,
            'memberInfo' => $memberInfo
        ];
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

    // =================== MAIN METHODS ===================

    public function getMyProgresProyek($id, Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data dosen tidak ditemukan'
                    ], 401);
                }
                return redirect()->route('profesional.dashboard')->with('error', 'Data dosen tidak ditemukan');
            }
            
            $dosenInfo = DB::table('d_profesional')
                ->where('profesional_id', $profesionalId)
                ->select('profesional_id', 'nama_profesional')
                ->first();

            // Check assignment info
            $assignmentInfo = $this->getProfesionalAssignmentInfo($id, $profesionalId);
            
            if (!$assignmentInfo['isLeader'] && !$assignmentInfo['isMember']) {
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda tidak memiliki akses ke proyek ini'
                    ], 403);
                }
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
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data proyek tidak ditemukan'
                    ], 404);
                }
                return redirect()->route('profesional.dataProyek')->with('error', 'Data proyek tidak ditemukan.');
            }
            
            // Get search parameter
            $search = $request->input('search');
            $perPageMyProgres = $request->input('per_page_my_progres', 5);
            $page = $request->input('page', 1);
            
            // Build query to get only progress assigned to current dosen
            $query = DB::table('t_progres_proyek')
                ->where('t_progres_proyek.proyek_id', $id)
                ->whereNull('t_progres_proyek.deleted_at');
                
            // Filter by assignment to current dosen - FIX AMBIGUOUS COLUMN
            if ($assignmentInfo['isLeader'] && $assignmentInfo['isMember']) {
                // Dosen is both leader and member, show progress assigned to either role
                $query->where(function($q) use ($assignmentInfo) {
                    $q->where('t_progres_proyek.project_leader_id', $assignmentInfo['leaderInfo']->project_leader_id)
                      ->orWhere('t_progres_proyek.project_member_profesional_id', $assignmentInfo['memberInfo']->project_member_profesional_id);
                });
            } elseif ($assignmentInfo['isLeader']) {
                // Only leader
                $query->where('t_progres_proyek.project_leader_id', $assignmentInfo['leaderInfo']->project_leader_id);
            } else {
                // Only member
                $query->where('t_progres_proyek.project_member_profesional_id', $assignmentInfo['memberInfo']->project_member_profesional_id);
            }
            
            $query->leftJoin('t_project_leader', 't_progres_proyek.project_leader_id', '=', 't_project_leader.project_leader_id')
                ->leftJoin('d_profesional as leader_profesional', function($join) {
                    $join->on('t_project_leader.leader_id', '=', 'leader_profesional.profesional_id')
                        ->where('t_project_leader.leader_type', '=', 'Profesional');
                })
                ->leftJoin('t_project_member_profesional', 't_progres_proyek.project_member_profesional_id', '=', 't_project_member_profesional.project_member_profesional_id')
                ->leftJoin('d_profesional as member_profesional', 't_project_member_profesional.profesional_id', '=', 'member_profesional.profesional_id')
                ->select(
                    't_progres_proyek.*',
                    'leader_profesional.nama_profesional as leader_profesional_nama',
                    'member_profesional.nama_profesional as member_profesional_nama'
                );
            
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('t_progres_proyek.nama_progres', 'like', "%{$search}%")
                    ->orWhere('t_progres_proyek.deskripsi_progres', 'like', "%{$search}%");
                });
            }
            
            // Pagination
            $myProgres = $query->orderBy('t_progres_proyek.created_at', 'desc')
                ->paginate($perPageMyProgres, ['*'], 'page', $page);
            
            // Process each item
            $myProgres->getCollection()->transform(function ($item) use ($assignmentInfo, $profesionalId) {
                // Get assigned name from JOIN data
                $item->assigned_name = $this->getAssignedNameFromJoinData($item);
                
                // All "my progres" can be edited and deleted by the assigned user
                $item->can_edit = true;
                $item->can_delete = true;
                $item->can_view_detail = true;
                $item->action_type = 'edit';
                
                // Additional flags
                $item->is_assigned_to_me = true; // Always true for "my progres"
                $item->is_created_by_me = ($item->created_by == $profesionalId);
                $item->user_role = $assignmentInfo['isLeader'] ? 'leader' : 'member';
                
                // Check if task is overdue
                $item->is_overdue = false;
                if ($item->status_progres === 'In Progress' && $item->tanggal_selesai_progres) {
                    $currentDate = Carbon::now();
                    $endDate = Carbon::parse($item->tanggal_selesai_progres);
                    $item->is_overdue = $currentDate->gt($endDate);
                }
                
                // Unset kolom tambahan yang tidak diperlukan di frontend
                unset($item->leader_profesional_nama);
                unset($item->member_profesional_nama);
                
                return $item;
            });

            $paginationHtml = ''; 
            if($myProgres->hasPages()) {
                $paginationHtml = view('vendor.pagination.custom', [
                    'paginator' => $myProgres,
                    'elements' => $myProgres->links()->elements,
                ])->render();
            }
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'assignmentInfo' => $assignmentInfo,
                    'data' => $myProgres->items(),
                    'proyek' => $proyek,
                    'pagination' => [
                        'current_page' => $myProgres->currentPage(),
                        'per_page_my_progres' => $perPageMyProgres,
                        'total' => $myProgres->total(),
                        'last_page' => $myProgres->lastPage(),
                        'html' => $paginationHtml
                    ]
                ]);
            }
            
            return view('pages.profesional.DataProyek.my_progres_proyek', [
                'proyek' => $proyek,
                'myProgres' => $myProgres,
                'search' => $search,
                'dosenInfo' => $dosenInfo,
                'assignmentInfo' => $assignmentInfo,
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error in getMyProgresProyek: ' . $e->getMessage());
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat memuat data: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()->route('profesional.dataProyek')->with('error', 'Terjadi kesalahan saat memuat data');
        }
    }

    private function getAssignedNameFromJoinData($item)
    {
        if (!empty($item->project_leader_id) && !empty($item->leader_profesional_nama)) {
            return $item->leader_profesional_nama;
        } 
        elseif (!empty($item->project_member_profesional_id) && !empty($item->member_profesional_nama)) {
            return $item->member_profesional_nama;
        }
        
        return 'Tidak Ditugaskan';
    }

    public function storeMyProgresProyek(Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
                ], 401);
            }

            // Check assignment info
            $assignmentInfo = $this->getProfesionalAssignmentInfo($request->proyek_id, $profesionalId);
            
            if (!$assignmentInfo['isLeader'] && !$assignmentInfo['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses untuk menambah progres di proyek ini'
                ], 403);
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

            // Date validation
            $dateValidation = $this->validateProgressDates($request, $request->proyek_id);
            if (!$dateValidation['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi tanggal gagal',
                    'errors' => $dateValidation['errors']
                ], 422);
            }

            $convertEmptyToNull = function($value) {
                return empty($value) ? null : $value;
            };

            // Check if single or multiple progres entries
            $isSingle = $request->input('is_single', 1);
            
            if ($isSingle == 1) {
                // Validate single progres entry
                $validator = Validator::make($request->all(), [
                    'proyek_id' => 'required|string|exists:m_proyek,proyek_id',
                    'nama_progres' => 'required|string|max:255',
                    'deskripsi_progres' => 'nullable|string',
                    'tanggal_mulai_progres' => 'nullable|date',
                    'tanggal_selesai_progres' => 'nullable|date|after_or_equal:tanggal_mulai_progres',
                    'status_progres' => 'required|in:To Do,In Progress,Done',
                    'persentase_progres' => 'required|integer|min:0|max:100',
                ]);
                
                if ($validator->fails()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Validasi gagal',
                        'errors' => $validator->errors()
                    ], 422);
                }

                // Generate UUID for progres ID
                $progresId = (string) Str::uuid();
                
                // Prepare assignment data (auto-assign to current profesional)
                $projectLeaderId = null;
                $projectMemberProfesionalId = null;
                
                if ($assignmentInfo['isLeader']) {
                    $projectLeaderId = $assignmentInfo['leaderInfo']->project_leader_id;
                } else {
                    $projectMemberProfesionalId = $assignmentInfo['memberInfo']->project_member_profesional_id;
                }
                
                // Insert data into t_progres_proyek table
                DB::table('t_progres_proyek')->insert([
                    'progres_proyek_id' => $progresId,
                    'proyek_id' => $request->proyek_id,
                    'project_leader_id' => $projectLeaderId,
                    'project_member_profesional_id' => $projectMemberProfesionalId,
                    'project_member_profesional_id' => null,
                    'project_member_mahasiswa_id' => null,
                    'assigned_to' => $assignmentInfo['isLeader'] ? $projectLeaderId : $projectMemberProfesionalId,
                    'nama_progres' => $request->nama_progres,
                    'deskripsi_progres' => $request->deskripsi_progres,
                    'tanggal_mulai_progres' => $convertEmptyToNull($request->tanggal_mulai_progres),
                    'tanggal_selesai_progres' => $convertEmptyToNull($request->tanggal_selesai_progres),
                    'status_progres' => $request->status_progres,
                    'persentase_progres' => $request->persentase_progres,
                    'created_at' => Carbon::now(),
                    'created_by' => $profesionalId, 
                ]);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Data progres berhasil ditambahkan',
                    'data' => [
                        'progres_id' => $progresId
                    ]
                ]);
                
            } else {
                // Handle multiple progres entries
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
                    // Validate each progres item dates
                    $tempRequest = new Request($progres);
                    $tempRequest->merge(['proyek_id' => $request->proyek_id]);
                    
                    if (isset($progres['status_progres']) && $progres['status_progres'] === 'In Progress') {
                        $dateValidation = $this->validateProgressDates($tempRequest, $request->proyek_id);
                        if (!$dateValidation['success']) {
                            $errors[] = "Error pada data ke-" . ($index + 1) . ": " . implode(', ', array_values($dateValidation['errors'])[0]);
                            continue;
                        }
                    }
                    
                    // Generate UUID for each progres
                    $progresId = (string) Str::uuid();
                    
                    // Prepare assignment data (auto-assign to current profesional)
                    $projectLeaderId = null;
                    $projectMemberProfesionalId = null;
                    
                    if ($assignmentInfo['isLeader']) {
                        $projectLeaderId = $assignmentInfo['leaderInfo']->project_leader_id;
                    } else {
                        $projectMemberProfesionalId = $assignmentInfo['memberInfo']->project_member_profesional_id;
                    }
                    
                    try {
                        // Insert data into t_progres_proyek table
                        DB::table('t_progres_proyek')->insert([
                            'progres_proyek_id' => $progresId,
                            'proyek_id' => $request->proyek_id,
                            'project_leader_id' => $projectLeaderId,
                            'project_member_profesional_id' => $projectMemberProfesionalId,
                            'project_member_profesional_id' => null,
                            'project_member_mahasiswa_id' => null,
                            'assigned_to' => $assignmentInfo['isLeader'] ? $projectLeaderId : $projectMemberProfesionalId,
                            'nama_progres' => $progres['nama_progres'],
                            'deskripsi_progres' => $progres['deskripsi_progres'] ?? null,
                            'tanggal_mulai_progres' => $convertEmptyToNull($progres['tanggal_mulai_progres'] ?? null),
                            'tanggal_selesai_progres' => $convertEmptyToNull($progres['tanggal_selesai_progres'] ?? null),
                            'status_progres' => $progres['status_progres'],
                            'persentase_progres' => $progres['persentase_progres'],
                            'created_at' => Carbon::now(),
                            'created_by' => $profesionalId,
                        ]);
                        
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
                    'data' => [
                        'inserted_ids' => $insertedIds
                    ]
                ]);
            }
            
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Error in storeMyProgresProyek: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getMyProgresDetail($id)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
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

            // Check assignment info and verify access
            $assignmentInfo = $this->getProfesionalAssignmentInfo($progres->proyek_id, $profesionalId);
            
            if (!$assignmentInfo['isLeader'] && !$assignmentInfo['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Verify this progress is assigned to current profesional
            $isAssignedToCurrentUser = false;
            if ($assignmentInfo['isLeader'] && $progres->project_leader_id === $assignmentInfo['leaderInfo']->project_leader_id) {
                $isAssignedToCurrentUser = true;
            } elseif ($assignmentInfo['isMember'] && $progres->project_member_profesional_id === $assignmentInfo['memberInfo']->project_member_profesional_id) {
                $isAssignedToCurrentUser = true;
            }

            if (!$isAssignedToCurrentUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Progres ini tidak ditugaskan kepada Anda'
                ], 403);
            }
            
            // Get assigned details
            $assignedName = $this->getAssignedName($progres);
            $assignedType = $this->getAssignedType($progres);
            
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
                'assignmentInfo' => $assignmentInfo,
                'canEdit' => true, // Always true for my progres
                'canDelete' => true, // Always true for my progres
                'editableFields' => ['status_progres', 'tanggal_mulai_progres', 'tanggal_selesai_progres'], // Limited fields
                'viewMode' => 'edit_limited',
                'isAssignedToCurrentUser' => true,
                'proyek' => $proyekData,
                'data' => $responseData
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error in getMyProgresDetail: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data progres: ' . $e->getMessage()
            ], 500);
        }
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
                }
            }
        } 
        else if (!empty($progres->project_member_profesional_id)) {
            $profesional = DB::table('t_project_member_profesional')
                ->join('d_profesional', 't_project_member_profesional.profesional_id', '=', 'd_profesional.profesional_id')
                ->where('t_project_member_profesional.project_member_profesional_id', $progres->project_member_profesional_id)
                ->select('d_profesional.nama_profesional')
                ->first();

            return $profesional ? $profesional->nama_profesional : 'Unknown Profesional';
        }
        
        return 'Not Assigned';
    }

    private function getAssignedType($progres)
    {
        if (!empty($progres->project_leader_id)) {
            return 'leader';
        } elseif (!empty($progres->project_member_profesional_id)) {
            return 'profesional';
        }
        return null;
    }

    public function updateMyProgresProyek($id, Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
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

            // Check assignment info and verify access
            $assignmentInfo = $this->getProfesionalAssignmentInfo($progres->proyek_id, $profesionalId);
            
            if (!$assignmentInfo['isLeader'] && !$assignmentInfo['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Verify this progress is assigned to current profesional
            $isAssignedToCurrentUser = false;
            if ($assignmentInfo['isLeader'] && $progres->project_leader_id === $assignmentInfo['leaderInfo']->project_leader_id) {
                $isAssignedToCurrentUser = true;
            } elseif ($assignmentInfo['isMember'] && $progres->project_member_profesional_id === $assignmentInfo['memberInfo']->project_member_profesional_id) {
                $isAssignedToCurrentUser = true;
            }

            if (!$isAssignedToCurrentUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya dapat mengedit progres yang ditugaskan kepada Anda'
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

            // Limited validation rules - only allow editing specific fields
            $validator = Validator::make($request->all(), [
                'status_progres' => 'required|in:To Do,In Progress,Done',
                'tanggal_mulai_progres' => 'nullable|date',
                'tanggal_selesai_progres' => 'nullable|date|after_or_equal:tanggal_mulai_progres',
                'deskripsi_progres' => 'nullable|string',
                'persentase_progres' => 'nullable|integer|min:0|max:100', // Added validation for percentage
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Prepare limited update data - FIXED: Include persentase_progres
            $updateData = [
                'status_progres' => $request->status_progres,
                'deskripsi_progres' => $request->deskripsi_progres,
                'persentase_progres' => $request->persentase_progres, // ADDED THIS LINE
                'updated_at' => Carbon::now(),
                'updated_by' => $profesionalId
            ];
            
            // Handle dates
            if ($request->status_progres === 'In Progress') {
                $updateData['tanggal_mulai_progres'] = $request->tanggal_mulai_progres ?: null;
                $updateData['tanggal_selesai_progres'] = $request->tanggal_selesai_progres ?: null;
            } else {
                // Preserve existing dates if not In Progress
                $updateData['tanggal_mulai_progres'] = $progres->tanggal_mulai_progres;
                $updateData['tanggal_selesai_progres'] = $progres->tanggal_selesai_progres;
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
            \Log::error('Error in updateMyProgresProyek: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateMyProgresWithSubProgres($id, Request $request)
    {
        try {
            $profesionalId = session('profesional_id');
            
            if (!$profesionalId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data profesional tidak ditemukan'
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
            $updateResult = $this->updateMyProgresProyek($id, $request);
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
            \Log::error('Error in updateMyProgresWithSubProgres: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }


    // =================== SUB PROGRES METHODS ===================

    public function getMySubProgres($progresId)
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

            // Check assignment info and verify access
            $assignmentInfo = $this->getProfesionalAssignmentInfo($progres->proyek_id, $profesionalId);
            
            if (!$assignmentInfo['isLeader'] && !$assignmentInfo['isMember']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses ke proyek ini'
                ], 403);
            }

            // Verify this progress is assigned to current profesional
            $isAssignedToCurrentUser = false;
            if ($assignmentInfo['isLeader'] && $progres->project_leader_id === $assignmentInfo['leaderInfo']->project_leader_id) {
                $isAssignedToCurrentUser = true;
            } elseif ($assignmentInfo['isMember'] && $progres->project_member_profesional_id === $assignmentInfo['memberInfo']->project_member_profesional_id) {
                $isAssignedToCurrentUser = true;
            }

            if (!$isAssignedToCurrentUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda hanya dapat melihat detail progres yang ditugaskan kepada Anda'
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
            \Log::error('Error in getMySubProgres: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data detail progres: ' . $e->getMessage()
            ], 500);
        }
    }
}
