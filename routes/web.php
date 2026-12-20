<?php

use App\Http\Controllers\AnalyticsExportController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\ContextController;
use App\Livewire\Admin\AdminWorkspace;
use App\Livewire\Admin\AutomationStudio;
use App\Livewire\Admin\WorkflowBuilder;
use App\Livewire\Analytics\AnalyticsDashboard;
use App\Livewire\Approvals\ApprovalsInbox;
use App\Livewire\Discussions\DiscussionWorkspace;
use App\Livewire\MyWorkspace;
use App\Livewire\Notifications\NotificationCenter;
use App\Livewire\OverviewDashboard;
use App\Livewire\Projects\ProjectDetail;
use App\Livewire\Projects\ProjectIndex;
use App\Livewire\Releases\ReleaseDetail;
use App\Livewire\Releases\ReleaseIndex;
use App\Livewire\Tickets\TicketCreate;
use App\Livewire\Tickets\TicketDetail;
use App\Livewire\Tickets\TicketKanban;
use App\Livewire\Tickets\TicketList;
use App\Livewire\UserSettings;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.post');
    Route::get('/login/2fa', [AuthController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [AuthController::class, 'verifyTwoFactor'])->name('login.2fa.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/context/project', [ContextController::class, 'switchProject'])->name('context.project');

    Route::get('/', OverviewDashboard::class)->name('overview');
    Route::get('/workspace', MyWorkspace::class)->name('workspace');
    Route::get('/settings', UserSettings::class)->name('settings.index');
    Route::get('/notifications', NotificationCenter::class)->name('notifications.index');

    // Projects
    Route::get('/projects', ProjectIndex::class)->name('projects.index');
    Route::get('/projects/{project}', ProjectDetail::class)->name('projects.show');

    // Tickets
    Route::get('/tickets', TicketList::class)->name('tickets.index');
    Route::get('/my-tickets', TicketList::class)->name('tickets.mine');
    Route::get('/kanban', TicketKanban::class)->name('tickets.kanban');
    Route::get('/tickets/create', TicketCreate::class)->name('tickets.create');
    Route::get('/tickets/{ticket}', TicketDetail::class)->name('tickets.show');

    // Approvals
    Route::get('/approvals', ApprovalsInbox::class)->name('approvals.index');

    // Discussions (WhatsApp-style Chat)
    Route::get('/discussions', DiscussionWorkspace::class)->name('discussions.index');

    // Releases
    Route::get('/releases', ReleaseIndex::class)->name('releases.index');
    Route::get('/releases/{release}', ReleaseDetail::class)->name('releases.show');

    // Analytics & Exports
    Route::get('/analytics', AnalyticsDashboard::class)->name('analytics.index');
    Route::get('/analytics/export/{format}', [AnalyticsExportController::class, 'export'])->name('analytics.export');

    // Administration
    Route::get('/admin', AdminWorkspace::class)->name('admin.index');
    Route::get('/admin/workflows', WorkflowBuilder::class)->name('admin.workflows');
    Route::get('/admin/automations', AutomationStudio::class)->name('admin.automations');

    // Private authorized attachment downloads & previews
    Route::get('/attachments/ticket/{attachment}', [AttachmentController::class, 'downloadTicketAttachment'])->name('attachments.ticket.download');
    Route::get('/attachments/ticket/{attachment}/preview', [AttachmentController::class, 'previewTicketAttachment'])->name('attachments.ticket.preview');
    Route::get('/attachments/release/{attachment}', [AttachmentController::class, 'downloadReleaseAttachment'])->name('attachments.release.download');
    Route::get('/attachments/chat/{attachment}', [AttachmentController::class, 'downloadChatAttachment'])->name('attachments.chat.download');
});
