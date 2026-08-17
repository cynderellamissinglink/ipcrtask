<?php

use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\IpcrController;
use App\Http\Controllers\Api\MatrixNodeController;
use Illuminate\Support\Facades\Route;

Route::get('employees', [EmployeeController::class, 'index']);
Route::post('employees', [EmployeeController::class, 'store']);
Route::get('employees/{employee}', [EmployeeController::class, 'show']);
Route::put('employees/{employee}', [EmployeeController::class, 'update']);
Route::delete('employees/{employee}', [EmployeeController::class, 'destroy']);
Route::get('employees/{employee}/matrix', [EmployeeController::class, 'matrix']);
Route::put('employees/{employee}/matrix', [EmployeeController::class, 'syncMatrix']);
Route::get('ipcrs', [IpcrController::class, 'index']);
Route::get('ipcrs/{ipcr}/template', [IpcrController::class, 'template']);
Route::post('ipcrs/{ipcr}/template', [IpcrController::class, 'saveTemplate']);
Route::post('employees/{employee}/ipcrs', [IpcrController::class, 'store']);
Route::delete('employees/{employee}/ipcrs/{ipcr}', [IpcrController::class, 'destroy']);
Route::put('matrix-nodes/{matrixNode}', [MatrixNodeController::class, 'update']);

Route::get('matrix-nodes', [MatrixNodeController::class, 'index']);
Route::get('matrix-nodes/with-matrix', [MatrixNodeController::class, 'withMatrix']);
Route::post('matrix-nodes', [MatrixNodeController::class, 'store']);
Route::put('matrix-nodes/{matrixNode}', [MatrixNodeController::class, 'update']);
Route::delete('matrix-nodes/{matrixNode}', [MatrixNodeController::class, 'destroy']);
Route::get('matrix-nodes/{matrixNode}/standards', [MatrixNodeController::class, 'standards']);
Route::put('matrix-nodes/{matrixNode}/standards', [MatrixNodeController::class, 'saveStandards']);