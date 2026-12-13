<?php if(auth()->check() && auth()->user()->can('view_whatsapp_chat')): ?>
<!-- WhatsApp Draggable Floating Widget -->
<div id="whatsapp-floating-container" dir="<?php echo e(app()->getLocale() == 'ar' ? 'rtl' : 'ltr'); ?>">

    <!-- Mini Floating Toast Notification (Shows on incoming message) -->
    <div id="whatsapp-fab-toast" class="whatsapp-fab-toast d-none">
        <div class="d-flex align-items-center gap-2">
            <span class="whatsapp-toast-avatar" id="whatsapp-toast-avatar">💬</span>
            <div class="whatsapp-toast-content">
                <strong id="whatsapp-toast-title"><?php echo e(__('New Message')); ?></strong>
                <p id="whatsapp-toast-body" class="mb-0 text-truncate"></p>
            </div>
            <button type="button" class="btn-close btn-close-white btn-sm ms-auto" id="whatsapp-toast-close" aria-label="<?php echo e(__('Close')); ?>"></button>
        </div>
    </div>

    <!-- Draggable Floating Action Button (FAB) -->
    <div id="whatsapp-floating-fab" class="whatsapp-floating-fab" title="<?php echo e(__('Instant WhatsApp Chats (Click to open or drag to move)')); ?>">
        <div class="whatsapp-fab-pulse" id="whatsapp-fab-pulse"></div>
        <div class="whatsapp-fab-inner">
            <svg class="whatsapp-fab-icon" viewBox="0 0 24 24" width="32" height="32" fill="currentColor">
                <path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.582 2.128 2.182-.573c.978.58 1.911.928 3.145.929 3.178 0 5.767-2.587 5.768-5.766.001-3.187-2.575-5.77-5.764-5.771zm3.392 8.244c-.144.405-.837.774-1.17.824-.312.045-.634.073-1.026-.067-.534-.19-1.229-.537-2.071-1.378-.842-.841-1.189-1.536-1.379-2.07-.14-.392-.112-.714-.067-1.026.05-.333.419-1.026.824-1.17.135-.048.271-.034.378.016.14.065.234.195.297.351.144.357.489 1.192.532 1.28.043.088.072.19.014.305-.057.116-.086.189-.172.29-.086.1-.182.223-.26.299-.086.084-.176.175-.076.347.1.172.444.733.953 1.242.656.656 1.209.86 1.381.96.172.1.273.086.375-.031.102-.117.439-.512.556-.687.117-.175.234-.146.39-.088.156.058.988.465 1.158.55.17.085.284.127.326.199.043.072.043.418-.101.823zM12 2C6.477 2 2 6.477 2 12c0 1.891.526 3.66 1.438 5.168L2 22l4.98-1.393A9.957 9.957 0 0 0 12 22c5.523 0 10-4.477 10-10S17.523 2 12 2zm0 18.167c-1.615 0-3.125-.494-4.382-1.343l-.314-.212-2.923.818.835-2.846-.231-.336A8.125 8.125 0 0 1 3.833 12c0-4.503 3.664-8.167 8.167-8.167 4.503 0 8.167 3.664 8.167 8.167 0 4.503-3.664 8.167-8.167 8.167z"/>
            </svg>
            <span class="whatsapp-fab-badge d-none" id="whatsapp-fab-badge">0</span>
        </div>
    </div>

    <!-- Draggable Floating Chat Window -->
    <div id="whatsapp-floating-window" class="whatsapp-floating-window d-none">
        <!-- Window Header (Drag Handle) -->
        <div class="whatsapp-window-header" id="whatsapp-window-header">
            <div class="d-flex align-items-center gap-2">
                <i class="ti ti-grip-vertical text-white opacity-75 whatsapp-drag-icon"></i>
                <div class="whatsapp-header-brand d-flex align-items-center gap-2">
                    <span class="whatsapp-header-dot"></span>
                    <h6 class="mb-0 text-white fw-bold"><?php echo e(__('Instant WhatsApp Chats')); ?></h6>
                    <span class="badge bg-white text-success rounded-pill fw-bold ms-1" id="whatsapp-window-unread-badge">0</span>
                </div>
            </div>
            <div class="whatsapp-header-actions d-flex align-items-center gap-1">
                <button type="button" class="btn btn-sm btn-icon text-white rounded-circle" id="whatsapp-window-refresh" title="<?php echo e(__('Refresh Chats')); ?>">
                    <i class="ti ti-refresh ti-xs"></i>
                </button>
                <a href="<?php echo e(route('admin.whatsapp-chat.index')); ?>" target="_blank" class="btn btn-sm btn-icon text-white rounded-circle" title="<?php echo e(__('Open in full page')); ?>">
                    <i class="ti ti-external-link ti-xs"></i>
                </a>
                <button type="button" class="btn btn-sm btn-icon text-white rounded-circle" id="whatsapp-window-compact" title="<?php echo e(__('Minimize window (Mobile/Compact mode)')); ?>">
                    <i class="ti ti-device-mobile ti-xs"></i>
                </button>
                <button type="button" class="btn btn-sm btn-icon text-white rounded-circle" id="whatsapp-window-maximize" title="<?php echo e(__('Maximize / Restore')); ?>">
                    <i class="ti ti-arrows-maximize ti-xs"></i>
                </button>
                <button type="button" class="btn btn-sm btn-icon text-white rounded-circle" id="whatsapp-window-close" title="<?php echo e(__('Close')); ?>">
                    <i class="ti ti-x ti-xs"></i>
                </button>
            </div>
        </div>

        <!-- Window Body (Dual Pane / Master-Detail) -->
        <div class="whatsapp-window-body">
            <!-- Sidebar: Conversations List -->
            <div class="whatsapp-widget-sidebar" id="whatsapp-widget-sidebar">
                <!-- Search & Filters -->
                <div class="p-2 border-bottom bg-white">
                    <div class="input-group input-group-merge input-group-sm mb-2">
                        <span class="input-group-text"><i class="ti ti-search ti-xs"></i></span>
                        <input type="text" class="form-control" id="whatsapp-widget-search" placeholder="<?php echo e(__('Search by name or number...')); ?>">
                        <button class="btn btn-outline-secondary btn-sm d-none" type="button" id="whatsapp-widget-search-clear">
                            <i class="ti ti-x ti-xs"></i>
                        </button>
                    </div>
                    <div class="d-flex gap-1 overflow-auto whatsapp-filters-bar pb-1">
                        <button type="button" class="btn btn-xs btn-primary rounded-pill flex-shrink-0 active filter-btn" data-filter="all"><?php echo e(__('All')); ?></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill flex-shrink-0 filter-btn" data-filter="unread"><?php echo e(__('Unread')); ?></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill flex-shrink-0 filter-btn" data-filter="customers"><?php echo e(__('Customers')); ?></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill flex-shrink-0 filter-btn" data-filter="drivers"><?php echo e(__('Drivers')); ?></button>
                    </div>
                </div>

                <!-- Conversations Scroll List -->
                <div class="whatsapp-conversations-list" id="whatsapp-widget-conversations-list">
                    <div class="text-center py-4 text-muted" id="whatsapp-conversations-loading">
                        <div class="spinner-border spinner-border-sm text-success" role="status"></div>
                        <p class="mt-2 mb-0 small"><?php echo e(__('Loading conversations...')); ?></p>
                    </div>
                </div>
            </div>

            <!-- Chat Pane: Active Thread -->
            <div class="whatsapp-widget-chat-pane" id="whatsapp-widget-chat-pane">
                <!-- Empty State (When no conversation active) -->
                <div class="whatsapp-chat-empty text-center p-4 my-auto" id="whatsapp-chat-empty-state">
                    <div class="whatsapp-empty-icon mb-3">
                        <i class="ti ti-brand-whatsapp text-success" style="font-size: 3.5rem;"></i>
                    </div>
                    <h6 class="fw-bold mb-1"><?php echo e(__('Select a conversation to start')); ?></h6>
                    <p class="text-muted small mb-0"><?php echo e(__('Choose from the conversations list to message instantly and read replies.')); ?></p>
                </div>

                <!-- Active Chat Container (Hidden until conversation clicked) -->
                <div class="whatsapp-chat-active-container d-none flex-column h-100" id="whatsapp-chat-active-container">
                    <!-- Chat Header -->
                    <div class="whatsapp-chat-header p-2 border-bottom bg-white d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                            <!-- Back Button for Mobile view / Compact Mode -->
                            <button type="button" class="btn btn-sm btn-icon btn-text-secondary rounded-circle whatsapp-back-btn" id="whatsapp-mobile-back" title="<?php echo e(__('Back to conversations list')); ?>">
                                <i class="ti ti-arrow-right"></i>
                            </button>
                            <div class="whatsapp-user-avatar" id="whatsapp-active-avatar">
                                <span class="avatar-initials bg-label-success rounded-circle">👤</span>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-bold small text-truncate" id="whatsapp-active-name" style="max-width: 170px;"><?php echo e(__('Customer Name')); ?></h6>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="text-muted small" id="whatsapp-active-phone">0500000000</span>
                                    <span class="badge bg-label-primary rounded-pill px-1" id="whatsapp-active-badge"><?php echo e(__('Customer')); ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- 24H Window Badge -->
                        <div class="text-end">
                            <span class="badge bg-label-success rounded-pill" id="whatsapp-window-status-badge" title="<?php echo e(__('24-hour free messaging window')); ?>">
                                <i class="ti ti-clock-check ti-xs me-1"></i>
                                <span><?php echo e(__('Window Open')); ?></span>
                            </span>
                        </div>
                    </div>

                    <!-- Messages Stream Container -->
                    <div class="whatsapp-messages-stream flex-grow-1 p-3 overflow-auto" id="whatsapp-messages-stream">
                        <div class="text-center py-4" id="whatsapp-messages-loading">
                            <div class="spinner-border spinner-border-sm text-success" role="status"></div>
                        </div>
                    </div>

                    <!-- Input Bar -->
                    <div class="whatsapp-chat-footer p-2 border-top bg-white">
                        <form id="whatsapp-widget-reply-form" class="d-flex align-items-center gap-2">
                            <!-- Quick Template Dropdown Button -->
                            <div class="dropdown">
                                <button type="button" class="btn btn-sm btn-icon btn-outline-secondary rounded-circle" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo e(__('Send approved WhatsApp template')); ?>">
                                    <i class="ti ti-template ti-xs"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm" id="whatsapp-templates-dropdown" style="max-height: 250px; overflow-y: auto;">
                                    <li class="dropdown-header text-uppercase small"><?php echo e(__('Approved Templates')); ?></li>
                                    <li><span class="dropdown-item text-muted small"><?php echo e(__('No templates available')); ?></span></li>
                                </ul>
                            </div>

                            <!-- Attach File Button -->
                            <button type="button" class="btn btn-sm btn-icon btn-outline-secondary rounded-circle" id="whatsapp-widget-attach-btn" title="<?php echo e(__('Attach file or image')); ?>">
                                <i class="ti ti-paperclip ti-xs"></i>
                            </button>
                            <input type="file" id="whatsapp-widget-file-input" class="d-none" accept="image/*,video/*,audio/*,.pdf,.doc,.docx,.xls,.xlsx,.txt">

                            <!-- Text Input -->
                            <input type="text" class="form-control form-control-sm rounded-pill" id="whatsapp-widget-message-input" placeholder="<?php echo e(__('Write your reply here...')); ?>" autocomplete="off" required>

                            <!-- Send Button -->
                            <button type="submit" class="btn btn-sm btn-success rounded-circle btn-icon flex-shrink-0" id="whatsapp-widget-send-btn" title="<?php echo e(__('Send')); ?>">
                                <i class="ti ti-send ti-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
    <!-- Modal: Confirm & Preview WhatsApp Template -->
    <div class="modal fade" id="whatsapp-confirm-template-modal" tabindex="-1" aria-hidden="true" style="z-index: 99999;">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
            <div class="modal-content shadow-lg border-0">
                <div class="modal-header border-bottom py-2 px-3 bg-light">
                    <h6 class="modal-title fw-bold mb-0 d-flex align-items-center text-primary">
                        <i class="ti ti-brand-whatsapp text-success me-2 fs-5"></i>
                        <span><?php echo e(__('Send Official Template (WhatsApp Template)')); ?></span>
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo e(__('Close')); ?>"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-dark" id="wa-modal-tpl-name">-</span>
                        <span class="badge bg-label-info text-uppercase" id="wa-modal-tpl-lang">AR</span>
                    </div>
                    <div class="text-muted small mb-1"><?php echo e(__('Preview of the template text to be sent:')); ?></div>
                    <div class="p-2 rounded bg-light border text-dark small" id="wa-modal-tpl-body" style="white-space: pre-wrap; font-size: 12px; max-height: 150px; overflow-y: auto;">
                        -
                    </div>
                    <!-- Dynamic Variables Section (shown when template has placeholders like <?php echo e(1); ?>, <?php echo e(2); ?>...) -->
                    <div class="mt-3 d-none" id="wa-modal-tpl-vars-section">
                        <label class="form-label fw-bold text-dark small mb-1 d-flex align-items-center">
                            <i class="ti ti-variable text-warning me-1"></i>
                            <span><?php echo e(__('Fill template variables (required):')); ?></span>
                        </label>
                        <div class="p-2 bg-light rounded border" id="wa-modal-tpl-vars-container"></div>
                    </div>
                    <div class="alert alert-danger py-2 px-3 small mt-3 mb-0 d-none" id="wa-modal-tpl-error"></div>
                </div>
                <div class="modal-footer border-top py-2 px-3 bg-light d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-label-secondary" data-bs-dismiss="modal"><?php echo e(__('Cancel')); ?></button>
                    <button type="button" class="btn btn-sm btn-success d-flex align-items-center" id="wa-modal-tpl-send-btn">
                        <i class="ti ti-send me-1"></i> <?php echo e(__('Send Template Now')); ?>

                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* ─────────────────────────────────────────────────────────────
   WhatsApp Draggable Floating Widget Styles
   ───────────────────────────────────────────────────────────── */
#whatsapp-floating-container {
    position: fixed;
    top: 0;
    left: 0;
    width: 0;
    height: 0;
    z-index: 99999; /* Ensure it stays above navbar, modals, and offcanvas */
    pointer-events: none; /* Allows click-through outside elements */
}

/* Floating Action Button (FAB) */
.whatsapp-floating-fab {
    position: fixed;
    bottom: 25px;
    left: 25px; /* Default RTL position */
    width: 58px;
    height: 58px;
    border-radius: 50%;
    cursor: grab;
    pointer-events: auto;
    user-select: none;
    touch-action: none;
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 24px rgba(37, 211, 102, 0.45);
    transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
}

[dir="ltr"] .whatsapp-floating-fab {
    left: auto;
    right: 25px;
}

.whatsapp-floating-fab:hover {
    transform: scale(1.08);
    box-shadow: 0 12px 28px rgba(37, 211, 102, 0.6);
}

.whatsapp-floating-fab:active {
    cursor: grabbing;
    transform: scale(0.96);
}

.whatsapp-fab-inner {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: linear-gradient(135deg, #25D366 0%, #128C7E 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    position: relative;
}

.whatsapp-fab-pulse {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: rgba(37, 211, 102, 0.4);
    animation: whatsapp-pulse 2s infinite;
    pointer-events: none;
    display: none;
}

@keyframes whatsapp-pulse {
    0% { transform: scale(1); opacity: 0.8; }
    50% { transform: scale(1.4); opacity: 0; }
    100% { transform: scale(1.4); opacity: 0; }
}

.whatsapp-fab-badge {
    position: absolute;
    top: -3px;
    right: -3px;
    background: #ea5455;
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    min-width: 22px;
    height: 22px;
    border-radius: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 5px;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 6px rgba(234, 84, 85, 0.5);
    animation: badge-bounce 0.4s ease;
}

@keyframes badge-bounce {
    0% { transform: scale(0); }
    80% { transform: scale(1.2); }
    100% { transform: scale(1); }
}

/* Toast Notification near FAB */
.whatsapp-fab-toast {
    position: fixed;
    bottom: 95px;
    left: 25px;
    max-width: 320px;
    background: rgba(18, 140, 126, 0.96);
    backdrop-filter: blur(8px);
    color: #ffffff;
    border-radius: 14px;
    padding: 10px 14px;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.25);
    pointer-events: auto;
    z-index: 100001;
    animation: toast-slide-up 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

[dir="ltr"] .whatsapp-fab-toast {
    left: auto;
    right: 25px;
}

@keyframes toast-slide-up {
    from { opacity: 0; transform: translateY(15px); }
    to { opacity: 1; transform: translateY(0); }
}

.whatsapp-toast-content strong {
    font-size: 13px;
    display: block;
}
.whatsapp-toast-content p {
    font-size: 12px;
    opacity: 0.92;
    max-width: 220px;
}

/* Draggable Floating Chat Window */
.whatsapp-floating-window {
    position: fixed;
    bottom: 95px;
    left: 25px;
    width: 760px;
    max-width: calc(100vw - 30px);
    height: 580px;
    max-height: calc(100vh - 110px);
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.22), 0 0 0 1px rgba(0, 0, 0, 0.06);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    pointer-events: auto;
    z-index: 100002;
    transition: width 0.25s ease, height 0.25s ease, border-radius 0.25s ease;
}

[dir="ltr"] .whatsapp-floating-window {
    left: auto;
    right: 25px;
}

/* Maximize / Fullscreen state */
.whatsapp-floating-window.maximized {
    top: 15px !important;
    left: 15px !important;
    right: 15px !important;
    bottom: 15px !important;
    width: calc(100vw - 30px) !important;
    height: calc(100vh - 30px) !important;
    max-width: none !important;
    max-height: none !important;
    border-radius: 14px !important;
}

/* Compact Mode (Single Column / Mobile View on Desktop) */
.whatsapp-floating-window.compact-mode {
    width: 380px !important;
    height: 560px !important;
    max-width: calc(100vw - 30px) !important;
    max-height: calc(100vh - 100px) !important;
}

.whatsapp-floating-window.compact-mode .whatsapp-widget-sidebar {
    width: 100% !important;
}

.whatsapp-floating-window.compact-mode .whatsapp-widget-chat-pane {
    width: 100% !important;
}

.whatsapp-floating-window.compact-mode .whatsapp-window-body.chat-active .whatsapp-widget-sidebar {
    display: none !important;
}

.whatsapp-floating-window.compact-mode .whatsapp-window-body:not(.chat-active) .whatsapp-widget-chat-pane {
    display: none !important;
}

/* Back button in chat header - hidden in normal dual pane, visible in compact/mobile */
.whatsapp-back-btn {
    display: none;
}

.whatsapp-floating-window.compact-mode .whatsapp-back-btn,
.whatsapp-floating-window.is-mobile-screen .whatsapp-back-btn {
    display: inline-flex !important;
}

/* Window Header */
.whatsapp-window-header {
    background: linear-gradient(135deg, #128C7E 0%, #075E54 100%);
    color: #ffffff;
    padding: 10px 14px;
    cursor: grab;
    user-select: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.whatsapp-window-header:active {
    cursor: grabbing;
}
.whatsapp-header-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #25D366;
    display: inline-block;
}

/* Window Body */
.whatsapp-window-body {
    flex: 1;
    display: flex;
    overflow: hidden;
    background: #f0f2f5;
}

/* Sidebar List */
.whatsapp-widget-sidebar {
    width: 290px;
    background: #ffffff;
    border-inline-end: 1px solid #e9ecef;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
}
.whatsapp-conversations-list {
    flex: 1;
    overflow-y: auto;
}
.whatsapp-conv-item {
    padding: 10px 12px;
    border-bottom: 1px solid #f8f9fa;
    cursor: pointer;
    transition: background 0.15s ease;
    display: flex;
    align-items: center;
    gap: 10px;
}
.whatsapp-conv-item:hover {
    background: #f8f9fa;
}
.whatsapp-conv-item.active {
    background: #e7f7ed;
    border-inline-start: 4px solid #25D366;
}
@keyframes conv-item-highlight {
    0%   { background-color: #d9fdd3; }
    100% { background-color: transparent; }
}
.whatsapp-conv-item.conv-item-new {
    animation: conv-item-highlight 1.5s ease-out forwards;
}
.whatsapp-conv-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
    font-size: 18px;
}
.whatsapp-conv-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* Chat Pane */
.whatsapp-widget-chat-pane {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #efeae2;
    position: relative;
}
.whatsapp-messages-stream {
    background-image: radial-gradient(rgba(0,0,0,0.04) 1px, transparent 0);
    background-size: 16px 16px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

/* Message Bubbles */
.whatsapp-bubble {
    max-width: 78%;
    padding: 8px 12px;
    border-radius: 12px;
    font-size: 13px;
    line-height: 1.45;
    position: relative;
    word-break: break-word;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}
.whatsapp-bubble.inbound {
    align-self: flex-start;
    background: #ffffff;
    color: #111b21;
    border-top-right-radius: 3px;
}
.whatsapp-bubble.outbound {
    align-self: flex-end;
    background: #d9fdd3;
    color: #111b21;
    border-top-left-radius: 3px;
}
.whatsapp-bubble-time {
    font-size: 10px;
    color: #667781;
    margin-top: 3px;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 3px;
}
.whatsapp-media-preview {
    max-width: 245px;
    min-width: 200px;
    border-radius: 8px;
    overflow: hidden;
    margin-bottom: 4px;
    background: rgba(0, 0, 0, 0.04);
}
.whatsapp-media-preview img {
    width: 100%;
    max-width: 100%;
    max-height: 190px;
    object-fit: cover;
    border-radius: 6px;
    cursor: pointer;
    display: block;
    transition: opacity 0.2s;
}
.whatsapp-media-preview img:hover {
    opacity: 0.92;
}
.whatsapp-media-preview video {
    width: 100%;
    min-width: 210px;
    max-height: 190px;
    background: #000;
    border-radius: 6px;
    display: block;
}
.whatsapp-audio-wrap {
    min-width: 220px;
    max-width: 250px;
    margin-bottom: 4px;
}
.whatsapp-audio-wrap audio {
    width: 100%;
    height: 38px;
    display: block;
}
.whatsapp-media-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    margin-top: 3px;
    font-size: 10.5px;
}
.whatsapp-media-dl-btn {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    color: #128C7E;
    text-decoration: none;
    font-weight: 600;
    padding: 2px 7px;
    border-radius: 4px;
    background: rgba(18, 140, 126, 0.08);
    transition: background 0.15s;
}
.whatsapp-media-dl-btn:hover {
    background: rgba(18, 140, 126, 0.16);
    color: #075E54;
}
.whatsapp-media-fallback {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    border-radius: 6px;
    background: rgba(0, 0, 0, 0.05);
    color: #6c757d;
    font-size: 11px;
}
.whatsapp-doc-card {
    background: rgba(0, 0, 0, 0.04);
    border: 1px solid rgba(0, 0, 0, 0.08);
    border-radius: 8px;
    padding: 6px 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    color: #2b343b;
    margin-bottom: 4px;
    transition: background 0.15s;
}
.whatsapp-doc-card:hover {
    background: rgba(0, 0, 0, 0.08);
    color: #111b21;
}

/* Responsive styles for Small Screens (< 768px) */
@media (max-width: 767.98px) {
    .whatsapp-floating-fab {
        width: 52px;
        height: 52px;
        bottom: 20px;
        left: 20px;
    }
    [dir="ltr"] .whatsapp-floating-fab {
        left: auto;
        right: 20px;
    }
    .whatsapp-floating-fab svg {
        width: 28px;
        height: 28px;
    }

    .whatsapp-floating-window {
        width: 100vw !important;
        height: 90vh !important;
        bottom: 0 !important;
        left: 0 !important;
        right: 0 !important;
        top: auto !important;
        border-radius: 20px 20px 0 0 !important;
        max-width: 100vw !important;
        max-height: 90vh !important;
    }
    .whatsapp-widget-sidebar {
        width: 100% !important;
    }
    .whatsapp-widget-chat-pane {
        width: 100% !important;
    }
    .whatsapp-window-body.chat-active .whatsapp-widget-sidebar {
        display: none !important;
    }
    .whatsapp-window-body:not(.chat-active) .whatsapp-widget-chat-pane {
        display: none !important;
    }
    .whatsapp-back-btn {
        display: inline-flex !important;
    }
    /* Hide compact button on actual mobile screens since it's already full width */
    #whatsapp-window-compact {
        display: none !important;
    }
}
</style>
<?php endif; ?>
<?php /**PATH C:\xampp\htdocs\safedestssss\resources\views/layouts/sections/whatsapp/floating-chat.blade.php ENDPATH**/ ?>