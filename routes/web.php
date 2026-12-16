<?php

use App\Http\Controllers\DownloadController;
use App\Http\Controllers\SessionController;
use App\Http\Middleware\EnsureRole;
use App\Livewire\Admin\CreateEmployee;
use App\Livewire\Admin\CreateUser;
use App\Livewire\Admin\EditEmployee;
use App\Livewire\Admin\EditUser;
use App\Livewire\Admin\Employees;
use App\Livewire\Admin\ImportEmployees;
use App\Livewire\Admin\ShowEmployee;
use App\Livewire\Admin\ShowUser;
use App\Livewire\Admin\Users;
use App\Livewire\Dashboard;
use App\Livewire\Direksi\Evaluate as DireksiEvaluate;
use App\Livewire\Direksi\EvaluationForm as DireksiEvaluationForm;
use App\Livewire\Direksi\EvaluationImport as DireksiEvaluationImport;
use App\Livewire\Evaluate;
use App\Livewire\EvaluationForm;
use App\Livewire\EvaluationImport;
use App\Livewire\Hr\History;
use App\Livewire\Hr\HrdInputForm;
use App\Livewire\Hr\HrdInputImport;
use App\Livewire\Hr\HrdInputIndex;
use App\Livewire\Hr\PeriodEdit;
use App\Livewire\Hr\PeriodIndex;
use App\Livewire\Hr\PeriodProgress;
use App\Livewire\Hr\PeriodShow;
use App\Livewire\Hr\Results;
use App\Livewire\Hr\Review;
use App\Livewire\Login;
use Illuminate\Support\Facades\Route;

Route::get('/login', Login::class)->name('login')->middleware('guest');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'logout'])->name('logout');
    Route::get('/', Dashboard::class)->name('dashboard');

    Route::get('/penilaian/karyawan/{evaluation}/create', EvaluationForm::class)
        ->whereNumber('evaluation')->middleware(EnsureRole::class.':head')->name('evaluate.create');
    Route::get('/penilaian/karyawan/{evaluation}/edit', EvaluationForm::class)
        ->whereNumber('evaluation')->middleware(EnsureRole::class.':head')->name('evaluate.edit');
    Route::get('/penilaian/karyawan/{evaluation}', EvaluationForm::class)
        ->whereNumber('evaluation')->middleware(EnsureRole::class.':head')->name('evaluate.show');

    Route::get('/penilaian/impor', EvaluationImport::class)
        ->middleware(EnsureRole::class.':head')->name('evaluate.import');
    Route::get('/penilaian/impor/template', [DownloadController::class, 'evaluationTemplate'])
        ->middleware(EnsureRole::class.':head')->name('evaluate.import.template');

    Route::middleware(EnsureRole::class.':direksi')->prefix('direksi')->name('direksi.')->group(function () {
        Route::get('/penilaian', DireksiEvaluate::class)->name('evaluate.index');
        Route::get('/penilaian/impor', DireksiEvaluationImport::class)->name('evaluate.import');
        Route::get('/penilaian/impor/template', [DownloadController::class, 'directorEvaluationTemplate'])
            ->name('evaluate.import.template');
        Route::get('/penilaian/karyawan/{evaluation}/create', DireksiEvaluationForm::class)
            ->whereNumber('evaluation')->name('evaluate.create');
        Route::get('/penilaian/karyawan/{evaluation}/edit', DireksiEvaluationForm::class)
            ->whereNumber('evaluation')->name('evaluate.edit');
        Route::get('/penilaian/karyawan/{evaluation}', DireksiEvaluationForm::class)
            ->whereNumber('evaluation')->name('evaluate.show');
    });

    Route::get('/penilaian/{evaluator?}', Evaluate::class)
        ->name('evaluate.index')
        ->middleware(EnsureRole::class.':head,hr,admin');

    Route::middleware(EnsureRole::class.':hr,admin')->prefix('hr')->name('hr.')->group(function () {
        Route::get('/periode', PeriodIndex::class)->name('periods');
        Route::get('/periode/{period}/edit', PeriodEdit::class)->whereNumber('period')->name('periods.edit');
        Route::get('/periode/{period}', PeriodShow::class)->name('periods.show');
        Route::get('/progres/{period?}', PeriodProgress::class)->whereNumber('period')->name('progress');
        Route::get('/tinjau/{period}/{evaluator}', Review::class)->name('review');
        Route::get('/hasil/{period?}', Results::class)->name('results');
        Route::get('/histori', History::class)->name('history');
        Route::get('/data-hrd/{period}/karyawan/{employee}', HrdInputForm::class)
            ->whereNumber('period')->whereNumber('employee')->name('hrd.input');
        Route::get('/data-hrd/{period}/impor', HrdInputImport::class)
            ->whereNumber('period')->name('hrd.import');
        Route::get('/data-hrd/{period?}', HrdInputIndex::class)->name('hrd');
        Route::get('/unduh/hasil/{period}', [DownloadController::class, 'results'])->name('download.results');
        Route::get('/unduh/template-hrd/{period}', [DownloadController::class, 'hrdTemplate'])->name('download.hrd');
    });

    Route::middleware(EnsureRole::class.':admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/pengguna', Users::class)->name('users');
        Route::get('/pengguna/tambah', CreateUser::class)->name('users.create');
        Route::get('/pengguna/{user}/edit', EditUser::class)->whereNumber('user')->name('users.edit');
        Route::get('/pengguna/{user}', ShowUser::class)->whereNumber('user')->name('users.show');
        Route::get('/karyawan', Employees::class)->name('employees');
        Route::get('/karyawan/tambah', CreateEmployee::class)->name('employees.create');
        Route::get('/karyawan/impor', ImportEmployees::class)->name('employees.import');
        Route::get('/karyawan/{employee}/edit', EditEmployee::class)->whereNumber('employee')->name('employees.edit');
        Route::get('/karyawan/{employee}', ShowEmployee::class)->whereNumber('employee')->name('employees.show');
        Route::get('/hrd/{period}/karyawan/{employee}', HrdInputForm::class)
            ->whereNumber('period')->whereNumber('employee')->name('hrd.input');
        Route::get('/hrd/{period}/impor', HrdInputImport::class)
            ->whereNumber('period')->name('hrd.import');
        Route::get('/hrd/{period?}', HrdInputIndex::class)->name('hrd');
        Route::get('/unduh/template-karyawan', [DownloadController::class, 'employeeTemplate'])->name('download.employees');
        Route::get('/unduh/template-hrd/{period}', [DownloadController::class, 'hrdTemplate'])->name('download.hrd');
    });
});
