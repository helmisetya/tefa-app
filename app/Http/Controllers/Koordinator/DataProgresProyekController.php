<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DataProgresProyekController extends Controller
{
    public function getProgresByProyek($id, Request $request){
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
            return redirect()->route('koordinator.dataProyek')->with('error', 'Data proyek tidak ditemukan.');
        }
        
        // Get search parameter
        $search = $request->input('search');
        $perPageProgresProyek = $request->input('per_page_progres_proyek', 3);
        $page = $request->input('page', 1);
        
        // Get progres data
        $query = DB::table('t_progres_proyek')
            ->where('t_progres_proyek.proyek_id', $id)
            ->whereNull('t_progres_proyek.deleted_at')
            ->select('t_progres_proyek.*');
        
        // Apply search filter
        if ($search) {
            $query->where(function($q) use ($search) {
                $q->where('nama_progres', 'like', "%{$search}%")
                ->orWhere('deskripsi_progres', 'like', "%{$search}%")
                ->orWhere('status_progres', 'like', "%{$search}%");
            });
        }
        
        // Pagination
        $progres = $query->orderBy('created_at', 'asc')
            ->paginate($perPageProgresProyek, ['*'], 'page', $page);
        
        // Process each item to add assignee name and check overdue status
        $progres->getCollection()->transform(function ($item) {
            $item->assigned_name = $this->getAssignedName($item);
            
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
                'data' => $progres->items(),
                'pagination' => [
                    'current_page' => $progres->currentPage(),
                    'per_page_progres_proyek' => $perPageProgresProyek,
                    'total' => $progres->total(),
                    'last_page' => $progres->lastPage(),
                    'html' => $paginationHtml
                ],
                'proyek' => $proyek
            ]);
        }
        
        return view('koordinator.progres-proyek.index', [
            'proyek' => $proyek,
            'progres' => $progres,
            'search' => $search
        ]);
    }

    private function getAssignedName($progres) 
    {
        if (!empty($progres->project_leader_id)) {
            $leader = DB::table('t_project_leader')
                ->where('project_leader_id', $progres->project_leader_id)
                ->whereNull('deleted_at')
                ->first();
                
            if ($leader) {
                if ($leader->leader_type === 'Dosen') {
                    $leaderDetail = DB::table('d_dosen')
                        ->where('dosen_id', $leader->leader_id)
                        ->first();
                    return $leaderDetail ? $leaderDetail->nama_dosen : 'Project Leader';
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
        else if (!empty($progres->project_member_dosen_id)) {
            $dosen = DB::table('t_project_member_dosen')
                ->join('d_dosen', 't_project_member_dosen.dosen_id', '=', 'd_dosen.dosen_id')
                ->where('t_project_member_dosen.project_member_dosen_id', $progres->project_member_dosen_id)
                ->select('d_dosen.nama_dosen')
                ->first();
            
            return $dosen ? $dosen->nama_dosen : 'Unknown Dosen';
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

    public function getTeamMembers($proyekId)
    {
        try {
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
            
            // Get dosen members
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
                
            // Get profesional members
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
                
            // Get mahasiswa members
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
                'data' => [
                    'leader' => $leaderDetail,
                    'dosen' => $dosenMembers,
                    'profesional' => $profesionalMembers,
                    'mahasiswa' => $mahasiswaMembers
                ],
                'proyek' => $proyek
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data tim: ' . $e->getMessage()
            ], 500);
        }
    }

    private function validateProgressDates(Request $request, $proyekId)
    {
        // Get project dates
        $proyek = DB::table('m_proyek')
            ->where('proyek_id', $proyekId)
            ->first();
            
        if (!$proyek) {
            return ['success' => false, 'message' => 'Proyek tidak ditemukan'];
        }
        
        $errors = [];
        
        // Validasi tanggal berdasarkan status progres
        if ($request->status_progres === 'In Progress') {
            if (empty($request->tanggal_mulai_progres)) {
                $errors['tanggal_mulai_progres'] = ['Tanggal mulai harus diisi untuk status In Progress'];
            }
            if (empty($request->tanggal_selesai_progres)) {
                $errors['tanggal_selesai_progres'] = ['Tanggal selesai harus diisi untuk status In Progress'];
            }
        }
        
        // Validasi dengan range tanggal proyek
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
            
            // Validasi start vs end date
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
                    $errors['status_progres'] = ['Status "To Do" tidak dapat dilakukan jika ada sub progres. Silakan ubah status ke "In Progress" atau "Done".'];
                } elseif ($persentase != 0) {
                    $errors['persentase_progres'] = ['Status "To Do" harus memiliki persentase 0%'];
                }
                break;
                
            case 'In Progress':
                if ($hasSubProgres) {
                    if ($totalSubProgres > 100) {
                        $errors['sub_progres'] = ["Total progres ({$totalSubProgres}%) melebihi 100%. Kurangi persentase beberapa pekerjaan."];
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
                        $errors['status_progres'] = ["Tidak dapat mengubah status ke 'Done'. Total progres adalah {$totalSubProgres}%, harus 100%."];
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

    public function deleteDataProgresProyek($id)
    {
        try {
            DB::beginTransaction();
            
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
            
            // Soft delete sub progres first
            DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => auth()->id()
                ]);
            
            // Soft delete main progres
            DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => auth()->id()
                ]);
                
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Data progres dan sub progres berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getProgresDetail($id)
    {
        try {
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
            
            // Get assigned details
            $assignedName = $this->getAssignedName($progres);
            $assignedType = $this->getAssignedType($progres);
            
            $progres->assigned_name = $assignedName;
            $progres->assigned_type = $assignedType;
            $progres->assigned_to = $this->getAssignedToValue($progres);
            
            return response()->json([
                'success' => true,
                'data' => $progres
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

    public function getSubProgres($progresId)
    {
        try {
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
                'message' => 'Terjadi kesalahan saat mengambil data sub progres: ' . $e->getMessage()
            ], 500);
        }
    }

    public function update($id, Request $request)
    {
        try {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'nama_progres' => 'required|string|max:255',
                'status_progres' => 'required|in:To Do,In Progress,Done',
                'persentase_progres' => 'required|integer|min:0|max:100',
                'deskripsi_progres' => 'nullable|string',
                'assigned_to' => 'nullable|string',
                'assigned_type' => 'nullable|in:leader,dosen,profesional,mahasiswa',
                'tanggal_mulai_progres' => 'nullable|date',
                'tanggal_selesai_progres' => 'nullable|date',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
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
            
            // Validate status consistency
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
            
            // Prepare assignment data
            $assignmentData = $this->prepareAssignmentData($request);
            
            // Prepare date data
            $dateData = $this->prepareDateData($request, $progres);
            
            // Update the record
            DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $id)
                ->update(array_merge([
                    'nama_progres' => $request->nama_progres,
                    'status_progres' => $request->status_progres,
                    'persentase_progres' => $request->persentase_progres,
                    'deskripsi_progres' => $request->deskripsi_progres,
                    'assigned_to' => $request->assigned_to,
                    'updated_at' => Carbon::now(),
                    'updated_by' => auth()->id()
                ], $assignmentData, $dateData));
                
            return response()->json([
                'success' => true,
                'message' => 'Data progres berhasil diperbarui'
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
            DB::beginTransaction();
            
            // Validate sub progres data
            $subProgresData = json_decode($request->input('sub_progres_data'), true);
            if (!is_array($subProgresData)) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Data sub progres tidak valid'
                ], 422);
            }
            
            // Validate each sub progres
            foreach ($subProgresData as $index => $subProgres) {
                if (empty($subProgres['nama_sub_progres'])) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Nama sub progres ke-" . ($index + 1) . " tidak boleh kosong"
                    ], 422);
                }
                
                $persentase = intval($subProgres['persentase_sub_progres'] ?? 0);
                if ($persentase < 0 || $persentase > 100) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => "Persentase sub progres ke-" . ($index + 1) . " harus antara 0-100%"
                    ], 422);
                }
            }
            
            // Calculate total percentage and validate
            $totalPersentase = collect($subProgresData)->sum('persentase_sub_progres');
            if ($totalPersentase > 100) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => "Total persentase sub progres ({$totalPersentase}%) tidak boleh melebihi 100%"
                ], 422);
            }
            
            // Update main percentage to match sub progres total
            $request->merge(['persentase_progres' => $totalPersentase]);
            
            // Update main progres
            $updateResult = $this->update($id, $request);
            if (!$updateResult->getData()->success) {
                DB::rollBack();
                return $updateResult;
            }
            
            // Handle sub progres
            $this->updateSubProgresData($id, $subProgresData);
            
            DB::commit();
            
            return response()->json([
                'success' => true,
                'message' => 'Data progres dan sub progres berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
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
                        'updated_by' => auth()->id()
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
                    'created_by' => auth()->id()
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
                    'deleted_by' => auth()->id()
                ]);
        }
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

    public function store(Request $request)
    {
        try {
            $isSingle = $request->input('is_single', 1);
            
            if ($isSingle == 1) {
                return $this->storeSingleProgres($request);
            } else {
                return $this->storeMultipleProgres($request);
            }
            
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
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