<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Str;

class DataSubProgresProyekController extends Controller
{
    public function getSubProgresByProgres($progresProyekId, Request $request)
    {
        try {
            // Check if progres proyek exists
            $progresProyek = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progresProyek) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data progres proyek tidak ditemukan'
                ], 404);
            }
            
            // Get search parameter
            $search = $request->input('search');
            
            // Build query for sub progres
            $query = DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at');
            
            // Apply search filter
            if ($search) {
                $query->where(function($q) use ($search) {
                    $q->where('nama_sub_progres', 'like', "%{$search}%")
                      ->orWhere('deskripsi_sub_progres', 'like', "%{$search}%");
                });
            }
            
            // Get sub progres data
            $subProgres = $query->orderBy('created_at', 'asc')->get();
            
            // Calculate total percentage
            $totalSubProgres = $subProgres->count();
            $totalPercentage = $totalSubProgres > 0 ? 
                round($subProgres->sum('persentase_sub_progres') / $totalSubProgres) : 0;
            $completedTasks = $subProgres->where('persentase_sub_progres', 100)->count();
            
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'data' => $subProgres,
                    'summary' => [
                        'total_tasks' => $totalSubProgres,
                        'completed_tasks' => $completedTasks,
                        'total_percentage' => $totalPercentage,
                        'average_percentage' => $totalPercentage
                    ],
                    'progres_proyek' => $progresProyek
                ]);
            }
            
            return view('koordinator.sub-progres.index', [
                'progresProyek' => $progresProyek,
                'subProgres' => $subProgres,
                'summary' => [
                    'total_tasks' => $totalSubProgres,
                    'completed_tasks' => $completedTasks,
                    'total_percentage' => $totalPercentage
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Store new sub progres
     */
    public function store(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'progres_proyek_id' => 'required|string|exists:t_progres_proyek,progres_proyek_id',
                'nama_sub_progres' => 'required|string|max:255',
                'deskripsi_sub_progres' => 'nullable|string',
                'persentase_sub_progres' => 'required|integer|min:0|max:100',
            ], [
                'progres_proyek_id.required' => 'ID progres proyek harus diisi',
                'progres_proyek_id.exists' => 'Progres proyek tidak ditemukan',
                'nama_sub_progres.required' => 'Nama sub progres harus diisi',
                'nama_sub_progres.max' => 'Nama sub progres maksimal 255 karakter',
                'persentase_sub_progres.required' => 'Persentase sub progres harus diisi',
                'persentase_sub_progres.integer' => 'Persentase harus berupa angka',
                'persentase_sub_progres.min' => 'Persentase minimal 0',
                'persentase_sub_progres.max' => 'Persentase maksimal 100',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Check if progres proyek exists and not deleted
            $progresProyek = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $request->progres_proyek_id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progresProyek) {
                return response()->json([
                    'success' => false,
                    'message' => 'Progres proyek tidak ditemukan'
                ], 404);
            }
            
            // Generate UUID for sub progres
            $subProgresId = (string) Str::uuid();
            
            // Insert sub progres
            DB::table('t_sub_progres_proyek')->insert([
                'sub_progres_proyek_id' => $subProgresId,
                'progres_proyek_id' => $request->progres_proyek_id,
                'nama_sub_progres' => $request->nama_sub_progres,
                'deskripsi_sub_progres' => $request->deskripsi_sub_progres,
                'persentase_sub_progres' => $request->persentase_sub_progres,
                'created_at' => Carbon::now(),
                'created_by' => session('user_id', auth()->id())
            ]);
            
            // Update main progress percentage
            $this->updateMainProgressPercentage($request->progres_proyek_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Sub progres berhasil ditambahkan',
                'data' => [
                    'sub_progres_id' => $subProgresId
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Update sub progres
     */
    public function update($id, Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'nama_sub_progres' => 'required|string|max:255',
                'deskripsi_sub_progres' => 'nullable|string',
                'persentase_sub_progres' => 'required|integer|min:0|max:100',
            ], [
                'nama_sub_progres.required' => 'Nama sub progres harus diisi',
                'nama_sub_progres.max' => 'Nama sub progres maksimal 255 karakter',
                'persentase_sub_progres.required' => 'Persentase sub progres harus diisi',
                'persentase_sub_progres.integer' => 'Persentase harus berupa angka',
                'persentase_sub_progres.min' => 'Persentase minimal 0',
                'persentase_sub_progres.max' => 'Persentase maksimal 100',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            // Check if sub progres exists
            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('sub_progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$subProgres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sub progres tidak ditemukan'
                ], 404);
            }
            
            // Update sub progres
            DB::table('t_sub_progres_proyek')
                ->where('sub_progres_proyek_id', $id)
                ->update([
                    'nama_sub_progres' => $request->nama_sub_progres,
                    'deskripsi_sub_progres' => $request->deskripsi_sub_progres,
                    'persentase_sub_progres' => $request->persentase_sub_progres,
                    'updated_at' => Carbon::now(),
                    'updated_by' => session('user_id', auth()->id())
                ]);
            
            // Update main progress percentage
            $this->updateMainProgressPercentage($subProgres->progres_proyek_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Sub progres berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Delete sub progres
     */
    public function delete($id)
    {
        try {
            // Check if sub progres exists
            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('sub_progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$subProgres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sub progres tidak ditemukan'
                ], 404);
            }
            
            // Soft delete sub progres
            DB::table('t_sub_progres_proyek')
                ->where('sub_progres_proyek_id', $id)
                ->update([
                    'deleted_at' => Carbon::now(),
                    'deleted_by' => session('user_id', auth()->id())
                ]);
            
            // Update main progress percentage
            $this->updateMainProgressPercentage($subProgres->progres_proyek_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Sub progres berhasil dihapus'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghapus data: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Get detail of specific sub progres
     */
    public function show($id)
    {
        try {
            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('sub_progres_proyek_id', $id)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$subProgres) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sub progres tidak ditemukan'
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'data' => $subProgres
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil data: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Batch create multiple sub progres
     */
    public function storeBatch(Request $request)
    {
        try {
            // Validate input
            $validator = Validator::make($request->all(), [
                'progres_proyek_id' => 'required|string|exists:t_progres_proyek,progres_proyek_id',
                'sub_progres_data' => 'required|array|min:1',
                'sub_progres_data.*.nama_sub_progres' => 'required|string|max:255',
                'sub_progres_data.*.deskripsi_sub_progres' => 'nullable|string',
                'sub_progres_data.*.persentase_sub_progres' => 'required|integer|min:0|max:100',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            $insertedIds = [];
            $errors = [];
            
            DB::beginTransaction();
            
            foreach ($request->sub_progres_data as $index => $subProgresData) {
                try {
                    $subProgresId = (string) Str::uuid();
                    
                    DB::table('t_sub_progres_proyek')->insert([
                        'sub_progres_proyek_id' => $subProgresId,
                        'progres_proyek_id' => $request->progres_proyek_id,
                        'nama_sub_progres' => $subProgresData['nama_sub_progres'],
                        'deskripsi_sub_progres' => $subProgresData['deskripsi_sub_progres'] ?? null,
                        'persentase_sub_progres' => $subProgresData['persentase_sub_progres'],
                        'created_at' => Carbon::now(),
                        'created_by' => session('user_id', auth()->id())
                    ]);
                    
                    $insertedIds[] = $subProgresId;
                    
                } catch (\Exception $e) {
                    $errors[] = "Error pada data ke-" . ($index + 1) . ": " . $e->getMessage();
                }
            }
            
            if (count($errors) > 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menambahkan beberapa sub progres',
                    'errors' => $errors
                ], 422);
            }
            
            DB::commit();
            
            // Update main progress percentage
            $this->updateMainProgressPercentage($request->progres_proyek_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Semua sub progres berhasil ditambahkan',
                'data' => [
                    'inserted_ids' => $insertedIds
                ]
            ]);
            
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
    
    /**
     * Update main progress percentage based on sub progress average
     */
    private function updateMainProgressPercentage($progresProyekId)
    {
        try {
            // Get all sub progres for this progres proyek
            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at')
                ->get();
            
            // Calculate average percentage
            $totalSubProgres = $subProgres->count();
            $newPercentage = 0;
            
            if ($totalSubProgres > 0) {
                $totalPercentage = $subProgres->sum('persentase_sub_progres');
                $newPercentage = round($totalPercentage / $totalSubProgres);
            }
            
            // Determine status based on percentage
            $newStatus = 'To Do';
            if ($newPercentage > 0 && $newPercentage < 100) {
                $newStatus = 'In Progress';
            } elseif ($newPercentage == 100) {
                $newStatus = 'Done';
            }
            
            // Update main progress
            DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at')
                ->update([
                    'persentase_progres' => $newPercentage,
                    'status_progres' => $newStatus,
                    'updated_at' => Carbon::now(),
                    'updated_by' => session('user_id', auth()->id())
                ]);
                
            return true;
            
        } catch (\Exception $e) {
            // Log error but don't throw exception to avoid breaking the main operation
            \Log::error('Failed to update main progress percentage: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get summary statistics for a progres proyek
     */
    public function getSummary($progresProyekId)
    {
        try {
            // Check if progres proyek exists
            $progresProyek = DB::table('t_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at')
                ->first();
                
            if (!$progresProyek) {
                return response()->json([
                    'success' => false,
                    'message' => 'Progres proyek tidak ditemukan'
                ], 404);
            }
            
            // Get sub progres statistics
            $subProgres = DB::table('t_sub_progres_proyek')
                ->where('progres_proyek_id', $progresProyekId)
                ->whereNull('deleted_at')
                ->get();
            
            $totalTasks = $subProgres->count();
            $completedTasks = $subProgres->where('persentase_sub_progres', 100)->count();
            $inProgressTasks = $subProgres->where('persentase_sub_progres', '>', 0)
                                         ->where('persentase_sub_progres', '<', 100)->count();
            $todoTasks = $subProgres->where('persentase_sub_progres', 0)->count();
            
            $totalPercentage = $totalTasks > 0 ? 
                round($subProgres->sum('persentase_sub_progres') / $totalTasks) : 0;
            
            return response()->json([
                'success' => true,
                'data' => [
                    'progres_proyek' => $progresProyek,
                    'total_tasks' => $totalTasks,
                    'completed_tasks' => $completedTasks,
                    'in_progress_tasks' => $inProgressTasks,
                    'todo_tasks' => $todoTasks,
                    'total_percentage' => $totalPercentage,
                    'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil summary: ' . $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * Bulk update percentages for multiple sub progres
     */
    public function bulkUpdatePercentage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'updates' => 'required|array|min:1',
                'updates.*.sub_progres_id' => 'required|string|exists:t_sub_progres_proyek,sub_progres_proyek_id',
                'updates.*.persentase' => 'required|integer|min:0|max:100',
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }
            
            DB::beginTransaction();
            
            $progresProyekIds = [];
            
            foreach ($request->updates as $update) {
                // Get the progres_proyek_id for later main progress update
                $subProgres = DB::table('t_sub_progres_proyek')
                    ->where('sub_progres_proyek_id', $update['sub_progres_id'])
                    ->whereNull('deleted_at')
                    ->first();
                
                if ($subProgres) {
                    $progresProyekIds[] = $subProgres->progres_proyek_id;
                    
                    // Update the sub progres percentage
                    DB::table('t_sub_progres_proyek')
                        ->where('sub_progres_proyek_id', $update['sub_progres_id'])
                        ->update([
                            'persentase_sub_progres' => $update['persentase'],
                            'updated_at' => Carbon::now(),
                            'updated_by' => session('user_id', auth()->id())
                        ]);
                }
            }
            
            DB::commit();
            
            // Update main progress for all affected progres proyek
            $uniqueProgresProyekIds = array_unique($progresProyekIds);
            foreach ($uniqueProgresProyekIds as $progresProyekId) {
                $this->updateMainProgressPercentage($progresProyekId);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'Persentase sub progres berhasil diperbarui'
            ]);
            
        } catch (\Exception $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memperbarui data: ' . $e->getMessage()
            ], 500);
        }
    }
}