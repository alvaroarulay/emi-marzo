<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use ZipArchive;
use Illuminate\Support\Facades\Storage;

class ZipArchiveController extends Controller
{
    public function downloadZip()
    {         
        try { 
                $zip = new ZipArchive;
                $date = Carbon::now();
                $fileName = 'VS'.$date->format('Ymd') . '.' .'zip';
                if ($zip->open(storage_path($fileName), ZipArchive::CREATE) === TRUE)
                {
                    $files = \File::files(public_path('vsiaf/dbfs'));

                    foreach ($files as $key => $value) {
                        $file = basename($value);
                        $zip->addFile($value, $file);
                    }

                    $zip->close();
                }
                return response()->download(storage_path($fileName));
            } catch (Exception $e) {
               return print_r("hubo un error");
            }
            
    }
    public function downloadGtz()
        {
            $date = \Carbon\Carbon::now();
            $fileName = 'VS'.$date->format('Ymd').'.gtz';
            $contenido = "backup generado el ".$date->format('Y-m-d H:i:s');

            \File::put(storage_path($fileName), $contenido);

            return response()->download(storage_path($fileName));
        }
     public function downloadSql()
    {
        $backupPath = storage_path('app/backups');
        if (!file_exists($backupPath)) {
            mkdir($backupPath, 0755, true);
        }
        try {
            $date = Carbon::now();
            $database = env('DB_DATABASE');
            $username = env('DB_USERNAME');
            $password = env('DB_PASSWORD');
            $host = env('DB_HOST');
            $backupPath = storage_path('app/backups');
            $fileName = $date->format('Ymd') . '.sql';
            $command = "mysqldump --user={$username} --password={$password} --host={$host} --default-character-set=utf8mb4 {$database} > {$backupPath}/{$fileName}";
            exec($command); 
            /*$backup = new Dbbackup();
            $backup->archivo=$fileName;
            $backup->usuar=\Auth::user()->username;
            $backup->save();*/
            return response()->download(storage_path('app/backups/'.$fileName));
            
            } catch (Exception $e) {

               return print_r("hubo un error");
            }
            
    }
}

