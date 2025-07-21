<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    public function boot()
    {
        View::composer(['layouts.app', 'components.navbar', 'pages.Dosen.*', 'pages.Profesional.*', 'pages.Mahasiswa.*'], function ($view) {
            // Handle Dosen
            if (session('role') === 'Dosen' && session('dosen_id')) {
                $dosenId = session('dosen_id');
                
                $proyekList = DB::table('m_proyek')
                    ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
                    ->leftJoin('t_project_leader', 'm_proyek.proyek_id', '=', 't_project_leader.proyek_id')
                    ->select(
                        'm_proyek.proyek_id',
                        'm_proyek.nama_proyek',
                        'm_proyek.status_proyek',
                        'm_proyek.updated_at',
                        'd_mitra_proyek.nama_mitra',
                        DB::raw("CASE 
                            WHEN t_project_leader.leader_type = 'Dosen' AND t_project_leader.leader_id = '$dosenId' THEN 'Project Leader'
                            ELSE 'Anggota'
                        END as peran")
                    )
                    ->whereNull('m_proyek.deleted_at')
                    ->where(function($query) use ($dosenId) {
                        $query->where(function($q) use ($dosenId) {
                            $q->where('t_project_leader.leader_type', 'Dosen')
                              ->where('t_project_leader.leader_id', $dosenId);
                        })
                        ->orWhereExists(function($subquery) use ($dosenId) {
                            $subquery->select(DB::raw(1))
                                ->from('t_project_member_dosen')
                                ->whereRaw('t_project_member_dosen.proyek_id = m_proyek.proyek_id')
                                ->where('t_project_member_dosen.dosen_id', $dosenId)
                                ->whereNull('t_project_member_dosen.deleted_at');
                        });
                    })
                    ->orderBy('m_proyek.nama_proyek', 'asc')
                    ->get();
                
                $activeProyekId = session('active_proyek_id');
                $activeProyek = null;
                
                if ($proyekList->count() > 0) {
                    if (!$activeProyekId) {
                        $defaultProyek = $this->getDefaultProject($proyekList);
                        
                        if ($defaultProyek) {
                            $activeProyekId = $defaultProyek->proyek_id;
                            session(['active_proyek_id' => $activeProyekId]);
                        }
                    }
                    
                    if ($activeProyekId) {
                        $activeProyek = $proyekList->where('proyek_id', $activeProyekId)->first();
                        
                        if (!$activeProyek) {
                            $defaultProyek = $this->getDefaultProject($proyekList);
                            if ($defaultProyek) {
                                $activeProyekId = $defaultProyek->proyek_id;
                                $activeProyek = $defaultProyek;
                                session(['active_proyek_id' => $activeProyekId]);
                            }
                        }
                    }
                } else {
                    session()->forget('active_proyek_id');
                    $activeProyekId = null;
                    $activeProyek = null;
                }
                
                $view->with([
                    'proyekList' => $proyekList,
                    'activeProyek' => $activeProyek,
                    'activeProyekId' => $activeProyekId
                ]);
            }
            // Handle Profesional
            elseif (session('role') === 'Profesional' && session('profesional_id')) {
                $profesionalId = session('profesional_id');
                
                $proyekList = DB::table('m_proyek')
                    ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
                    ->leftJoin('t_project_leader', 'm_proyek.proyek_id', '=', 't_project_leader.proyek_id')
                    ->select(
                        'm_proyek.proyek_id',
                        'm_proyek.nama_proyek',
                        'm_proyek.status_proyek',
                        'm_proyek.updated_at',
                        'd_mitra_proyek.nama_mitra',
                        DB::raw("CASE 
                            WHEN t_project_leader.leader_type = 'Profesional' AND t_project_leader.leader_id = '$profesionalId' THEN 'Project Leader'
                            ELSE 'Anggota'
                        END as peran")
                    )
                    ->whereNull('m_proyek.deleted_at')
                    ->where(function($query) use ($profesionalId) {
                        $query->where(function($q) use ($profesionalId) {
                            $q->where('t_project_leader.leader_type', 'Profesional')
                              ->where('t_project_leader.leader_id', $profesionalId);
                        })
                        ->orWhereExists(function($subquery) use ($profesionalId) {
                            $subquery->select(DB::raw(1))
                                ->from('t_project_member_profesional')
                                ->whereRaw('t_project_member_profesional.proyek_id = m_proyek.proyek_id')
                                ->where('t_project_member_profesional.profesional_id', $profesionalId)
                                ->whereNull('t_project_member_profesional.deleted_at');
                        });
                    })
                    ->orderBy('m_proyek.nama_proyek', 'asc')
                    ->get();
                
                $activeProyekId = session('active_proyek_id');
                $activeProyek = null;

                if ($proyekList->count() > 0) {
                    if (!$activeProyekId) {
                        $defaultProyek = $this->getDefaultProject($proyekList);
                        
                        if ($defaultProyek) {
                            $activeProyekId = $defaultProyek->proyek_id;
                            session(['active_proyek_id' => $activeProyekId]);
                        }
                    }
                    
                    if ($activeProyekId) {
                        $activeProyek = $proyekList->where('proyek_id', $activeProyekId)->first();
                        
                        if (!$activeProyek) {
                            $defaultProyek = $this->getDefaultProject($proyekList);
                            if ($defaultProyek) {
                                $activeProyekId = $defaultProyek->proyek_id;
                                $activeProyek = $defaultProyek;
                                session(['active_proyek_id' => $activeProyekId]);
                            }
                        }
                    }
                } else {
                    session()->forget('active_proyek_id');
                    $activeProyekId = null;
                    $activeProyek = null;
                }

                $view->with([
                    'proyekList' => $proyekList,
                    'activeProyek' => $activeProyek,
                    'activeProyekId' => $activeProyekId
                ]);
            }
            // Handle Mahasiswa
            elseif (session('role') === 'Mahasiswa' && session('mahasiswa_id')) {
                $mahasiswaId = session('mahasiswa_id');
                
                // Mahasiswa hanya bisa mengakses proyek yang dia ikuti sebagai anggota
                $proyekList = DB::table('m_proyek')
                    ->join('d_mitra_proyek', 'm_proyek.mitra_proyek_id', '=', 'd_mitra_proyek.mitra_proyek_id')
                    ->join('t_project_member_mahasiswa', 'm_proyek.proyek_id', '=', 't_project_member_mahasiswa.proyek_id')
                    ->select(
                        'm_proyek.proyek_id',
                        'm_proyek.nama_proyek',
                        'm_proyek.status_proyek',
                        'm_proyek.updated_at',
                        'd_mitra_proyek.nama_mitra',
                        DB::raw("'Anggota' as peran") // Mahasiswa selalu anggota
                    )
                    ->whereNull('m_proyek.deleted_at')
                    ->whereNull('t_project_member_mahasiswa.deleted_at')
                    ->where('t_project_member_mahasiswa.mahasiswa_id', $mahasiswaId)
                    ->orderBy('m_proyek.nama_proyek', 'asc')
                    ->get();
                
                $activeProyekMahasiswaId = session('active_proyek_id');
                $activeProyek = null;
                
                if ($proyekList->count() > 0) {
                    if (!$activeProyekMahasiswaId) {
                        $defaultProyek = $this->getDefaultProject($proyekList);
                        
                        if ($defaultProyek) {
                            $activeProyekMahasiswaId = $defaultProyek->proyek_id;
                            session(['active_proyek_id' => $activeProyekMahasiswaId]);
                        }
                    }
                    
                    if ($activeProyekMahasiswaId) {
                        $activeProyek = $proyekList->where('proyek_id', $activeProyekMahasiswaId)->first();
                        
                        if (!$activeProyek) {
                            $defaultProyek = $this->getDefaultProject($proyekList);
                            if ($defaultProyek) {
                                $activeProyekMahasiswaId = $defaultProyek->proyek_id;
                                $activeProyek = $defaultProyek;
                                session(['active_proyek_id' => $activeProyekMahasiswaId]);
                            }
                        }
                    }
                } else {
                    session()->forget('active_proyek_id');
                    $activeProyekMahasiswaId = null;
                    $activeProyek = null;
                }

                $view->with([
                    'proyekList' => $proyekList,
                    'activeProyek' => $activeProyek,
                    'activeProyekMahasiswaId' => $activeProyekMahasiswaId
                ]);
            }
            // Default untuk role lain
            else {
                $view->with([
                    'proyekList' => collect(),
                    'activeProyek' => null,
                    'activeProyekId' => null,
                    'activeProyekId' => null,
                    'activeProyekMahasiswaId' => null
                ]);
            }
        });
    }

    private function getDefaultProject($proyekList)
    {
        if ($proyekList->isEmpty()) {
            return null;
        }
        
        $inProgressProjects = $proyekList->where('status_proyek', 'In Progress');
        
        if ($inProgressProjects->count() > 0) {
            return $inProgressProjects->sortByDesc('updated_at')->first();
        }
        
        return $proyekList->sortByDesc('updated_at')->first();
    }

    public function register(): void
    {
        //
    }
}