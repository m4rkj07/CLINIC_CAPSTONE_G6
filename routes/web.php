<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OtpController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\BalanceApiController;
use App\Http\Controllers\StudentApiController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\User\HotlineController;
use App\Http\Controllers\Admin\LabTestController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\OfficeOfSafetyController;
use App\Http\Controllers\LabResultRequestController;
use App\Http\Controllers\StudentLabResultController;
use App\Http\Controllers\Admin\ConsultationController;
use App\Http\Controllers\Admin\InventoryLogController;

Route::get('/', fn () => redirect('login'));

Route::get('/chatbot', function () {
    return view('chatbot.index');
})->name('chatbot.view');

Route::post('/chatbot/ask', [ChatbotController::class, 'ask'])->name('chatbot.ask');

Route::post('/module-unlock/{module}', function (\Illuminate\Http\Request $request, $module) {
    if (!\Hash::check($request->password, $request->user()->password)) {
        return response()->json(['error' => 'Invalid password'], 401);
    }

    $request->session()->put("unlocked_$module", true);
    return response()->json(['success' => true]);
})->name('module.unlock');

// Additional chatbot endpoints from your controller
Route::post('/chatbot/send', [ChatbotController::class, 'sendMessage'])->name('chatbot.send');
Route::post('/chatbot/new-conversation', [ChatbotController::class, 'newConversation'])->name('chatbot.new');
Route::get('/chatbot/history', [ChatbotController::class, 'history'])->name('chatbot.history');
Route::get('/chatbot/conversation/{id}', [ChatbotController::class, 'getConversation'])->name('chatbot.conversation');
Route::get('/chatbot/follow-up-questions', [ChatbotController::class, 'getFollowUpQuestions'])->name('chatbot.followup');
Route::get('/office-of-safety', [OfficeOfSafetyController::class, 'index'])
    ->name('office-of-safety')
    ->middleware(['auth', 'module.password:office-of-safety']);

Route::get('/student', [StudentApiController::class, 'index'])
        ->name('student.index')
        ->middleware(['auth', 'module.password:student']);

Route::get('/balance-history', [BalanceApiController::class, 'index'])
    ->name('balance-history.index')
    ->middleware(['auth', 'module.password:balance-history']);


Route::middleware(['auth', 'prevent-back-history'])->group(function () {

    // OTP routes (for users who haven't verified yet)
    Route::middleware('otp.not.verified')->group(function () {
        Route::get('/otp-verify', [OtpController::class, 'show'])->name('otp.verify');
        Route::post('/otp-verify', [OtpController::class, 'verify'])->name('otp.submit');
        Route::post('/otp-cancel', [OtpController::class, 'cancel'])->name('otp.cancel');
        Route::post('/otp/resend', [OtpController::class, 'resend'])->name('otp.resend');
    });

    // Admin-only
    Route::middleware(['otp.verified', 'role:admin,super_admin,doctor,nurse'])->group(function () {
        Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::get('/admin/patient-search', function (\Illuminate\Http\Request $request) {
            $query = $request->query('query');
            return \App\Models\User::where('name', 'LIKE', "%{$query}%")
                ->select('id', 'name')
                ->limit(10)
                ->get();
        })->name('admin.patient.search');
        Route::get('/admin/patient-lookup', [ConsultationController::class, 'lookupUser']);

        Route::post('/reports/view-pdf', [OfficeOfSafetyController::class, 'viewPdf'])->name('reports.view-pdf');


        Route::prefix('admin/inventory')
            ->name('admin.inventory.')
            ->middleware(['auth', 'module.password:inventory'])
            ->group(function () {
                Route::get('/', [InventoryController::class, 'index'])->name('index');
                Route::post('/', [InventoryController::class, 'store'])->name('store');
                Route::put('/{inventory}', [InventoryController::class, 'update'])->name('update');
                Route::delete('/{inventory}', [InventoryController::class, 'destroy'])->name('destroy');
                Route::patch('/{inventory}/archive', [InventoryController::class, 'archive'])->name('archive');
                Route::patch('/{inventory}/restore', [InventoryController::class, 'restore'])->name('restore');

                Route::get('/export/csv', [InventoryController::class, 'exportCsv'])->name('export.csv');
                Route::get('/export/excel', [InventoryController::class, 'exportExcel'])->name('export.excel');
                Route::get('/export/pdf', [InventoryController::class, 'exportPdf'])->name('export.pdf');

                Route::get('/archive', [InventoryController::class, 'archives'])->name('archive.list');
            });


        Route::prefix('admin/inventory/archives')->name('admin.inventory.archives.')->group(function () {
            Route::get('/export/csv', [InventoryController::class, 'exportArchiveCsv'])->name('export.csv');
            Route::get('/export/excel', [InventoryController::class, 'exportArchiveExcel'])->name('export.excel');
            Route::get('/export/pdf', [InventoryController::class, 'exportArchivePdf'])->name('export.pdf');
        });

        Route::prefix('admin/consultation')
            ->name('admin.consultation.')
            ->middleware(['auth', 'module.password:consultation'])
            ->group(function () {
                Route::get('/export/pdf', [ConsultationController::class, 'exportTablePdf'])->name('export.pdf');
                Route::get('/export/csv', [ConsultationController::class, 'exportCsv'])->name('export.csv');
                Route::get('/export/xlsx', [ConsultationController::class, 'exportXlsx'])->name('export.xlsx');

                Route::get('/archive', [ConsultationController::class, 'archives'])->name('archive.list');

                Route::get('/', [ConsultationController::class, 'index'])->name('index');
                Route::post('/', [ConsultationController::class, 'store'])->name('store');
                Route::get('/{consultation}', [ConsultationController::class, 'show'])->name('show');
                Route::delete('/{consultation}', [ConsultationController::class, 'destroy'])->name('destroy');
                Route::patch('/{consultation}/archive', [ConsultationController::class, 'archive'])->name('archive');
                Route::patch('/{consultation}/restore', [ConsultationController::class, 'restore'])->name('restore');
                Route::get('/{consultation}/pdf', [ConsultationController::class, 'exportPdf'])->name('pdf');

                Route::get('/archive/export/pdf', [ConsultationController::class, 'exportArchivedPdf'])->name('archive.export.pdf');
                Route::get('/archive/export/csv', [ConsultationController::class, 'exportArchivedCsv'])->name('archive.export.csv');
                Route::get('/archive/export/xlsx', [ConsultationController::class, 'exportArchivedXlsx'])->name('archive.export.xlsx');
            });


        Route::prefix('admin/labtests')
            ->name('admin.labtests.')
            ->middleware(['auth', 'module.password:labtests'])
            ->group(function () {
                Route::get('/{test:test_code}/export', [LabTestController::class, 'export'])->name('export');

                Route::get('/archive', [LabTestController::class, 'archives'])->name('archive.list');

                Route::get('/', [LabTestController::class, 'index'])->name('index');
                Route::post('/', [LabTestController::class, 'store'])->name('store');
                Route::get('/{test:test_code}', [LabTestController::class, 'show'])->name('show');
                Route::get('/{test:test_code}/edit', [LabTestController::class, 'edit'])->name('edit');
                Route::put('/{test:test_code}', [LabTestController::class, 'update'])->name('update');
                Route::delete('/{labTest:test_code}', [LabTestController::class, 'destroy'])->name('destroy');
                Route::patch('/{labTest}/archive', [LabTestController::class, 'archive'])->name('archive');
                Route::put('/{test_code}/restore', [LabTestController::class, 'restore'])->name('restore');
            });


        Route::prefix('list-of-user')
            ->name('users.')
            ->middleware(['auth', 'module.password:users'])
            ->group(function () {
                Route::get('/user', [UsersController::class, 'index'])->name('index');
                Route::post('/user', [UsersController::class, 'store'])->name('store');
            });

        Route::put('/users/{user}', [UsersController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UsersController::class, 'destroy'])->name('users.destroy');

        Route::get('/admin/inventory/logs', [InventoryLogController::class, 'index'])->name('admin.inventory.logs');

        Route::prefix('admin/appointments')
            ->name('admin.appointments.')
            ->middleware(['auth', 'module.password:appointments'])
            ->group(function () {
                Route::get('/', [AppointmentController::class, 'index'])->name('index');
                Route::get('/create', [AppointmentController::class, 'create'])->name('create');
                Route::post('/', [AppointmentController::class, 'store'])->name('store');
                Route::get('/{appointment}/edit', [AppointmentController::class, 'edit'])->name('edit');
                Route::put('/{appointment}', [AppointmentController::class, 'update'])->name('update');
                Route::delete('/{appointment}', [AppointmentController::class, 'destroy'])->name('destroy');

                Route::patch('/{appointment}/archive', [AppointmentController::class, 'archive'])->name('archive');
                Route::patch('/{appointment}/restore', [AppointmentController::class, 'restore'])->name('restore');
            });

        
        Route::prefix('admin/labresults')
            ->name('admin.labresults.')
            ->middleware(['auth', 'module.password:labresults'])
            ->group(function () {
                Route::get('/', [LabResultRequestController::class, 'index'])->name('index');
                Route::post('/', [LabResultRequestController::class, 'store'])->name('store');
                Route::put('/{labresult}', [LabResultRequestController::class, 'update'])->name('update');
                Route::delete('/{labresult}', [LabResultRequestController::class, 'destroy'])->name('destroy');
                Route::put('/archive/{labresult}', [LabResultRequestController::class, 'archive'])->name('archive');
            });

    });

    // User-only
    Route::middleware(['otp.verified', 'role:user,student'])->group(function () {
        Route::get('/user/dashboard', [UserDashboardController::class, 'index'])->name('user.dashboard');

        // User Appointments
        Route::get('/user/appointments', [AppointmentController::class, 'userIndex'])->name('user.appointments.index');
        Route::post('/user/appointments', [AppointmentController::class, 'userStore'])->name('user.appointments.store');

        // Lab Results for 'user' and 'student' roles
        Route::get('/user/labrequest', [StudentLabResultController::class, 'index'])->name('user.labrequest.index');
        Route::post('/user/labrequest', [StudentLabResultController::class, 'store'])->name('user.labrequest.store');

        Route::prefix('user')->name('user.')->group(function () {
            Route::get('/hotlines', [HotlineController::class, 'index'])->name('hotlines.index');
        });
    });


});

require __DIR__.'/auth.php';
