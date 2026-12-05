<?php
$helpRole = (string) ($authUser['role'] ?? 'guest');
$helpIntro = match ($helpRole) {
    'student' => 'Hi! I can help you enroll in courses, open lessons, track progress, and submit your work.',
    'teacher' => 'Hi! I can help you create courses, upload course covers, manage lessons, and check student progress.',
    'admin' => 'Hi! I can help you navigate user, course, report, and platform settings.',
    default => 'Hi! I can help you explore the site, create an account, or sign in.',
};
$helpQuestions = match ($helpRole) {
    'student' => ['How do I enroll in a course?', 'Where can I view my lessons?', 'How do I track my progress?', 'How do I submit my work?'],
    'teacher' => ['How do I create a course?', 'How do I upload a course cover?', 'How do I manage lessons?', 'How do I view student progress?'],
    'admin' => ['How do I search the platform?', 'Where can I manage users?', 'Where can I view reports?', 'Where are system settings?'],
    default => ['How do I find courses?', 'How do I create an account?', 'How do I log in?', 'How do I reset my password?'],
};
$helpAvatar = asset('images/assistance-transparent.webp');
?>
<div class="sb-help-widget" data-endpoint="<?= e(url('/help/chat')) ?>" data-avatar="<?= e($helpAvatar) ?>" data-role="<?= e($helpRole) ?>">
    <section class="sb-help-panel" id="sbHelpPanel" role="dialog" aria-labelledby="sbHelpTitle" aria-modal="false" hidden>
        <header class="sb-help-header">
            <div class="sb-help-heading">
                <span class="sb-help-avatar"><img src="<?= e($helpAvatar) ?>" alt=""></span>
                <div>
                    <h2 id="sbHelpTitle">StudyBridge Help</h2>
                    <span>Your site guide</span>
                </div>
            </div>
            <button type="button" class="sb-help-close" id="sbHelpClose" aria-label="Close help chat"><i class="bi bi-x-lg"></i></button>
        </header>

        <div class="sb-help-messages" id="sbHelpMessages" role="log" aria-live="polite" aria-relevant="additions">
            <div class="sb-help-row sb-help-row-bot">
                <span class="sb-help-message-avatar"><img src="<?= e($helpAvatar) ?>" alt=""></span>
                <div class="sb-help-message sb-help-message-bot"><?= e($helpIntro) ?></div>
            </div>
        </div>

        <div class="sb-help-quick-questions" aria-label="Quick questions">
            <?php foreach ($helpQuestions as $question): ?>
                <button type="button"><?= e($question) ?></button>
            <?php endforeach; ?>
        </div>

        <form class="sb-help-form" id="sbHelpForm">
            <?= csrf_field() ?>
            <label class="visually-hidden" for="sbHelpInput">Ask a question</label>
            <input type="text" id="sbHelpInput" name="message" maxlength="500" placeholder="Ask a question..." autocomplete="off" required>
            <button type="submit" aria-label="Send message"><i class="bi bi-send-fill"></i></button>
        </form>
    </section>

    <button type="button" class="sb-help-toggle" id="sbHelpToggle" aria-label="Open help chat" aria-expanded="false" aria-controls="sbHelpPanel">
        <img src="<?= e($helpAvatar) ?>" alt="">
        <span class="sb-help-toggle-label">Help</span>
    </button>
</div>
