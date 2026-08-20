<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['name','size'=>18]));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['name','size'=>18]), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<svg class="ui-icon" width="<?php echo e($size); ?>" height="<?php echo e($size); ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
<?php switch($name):
case ('home'): ?><path d="M3 11.5 12 4l9 7.5"/><path d="M5 10.5V20h14v-9.5"/><path d="M9.5 20v-5h5v5"/><?php break; ?>
<?php case ('calendar'): ?><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/><?php break; ?>
<?php case ('users'): ?><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/><?php break; ?>
<?php case ('crm'): ?><circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/><?php break; ?>
<?php case ('spark'): ?><path d="m12 3 1.4 4.1L17.5 8.5l-4.1 1.4L12 14l-1.4-4.1-4.1-1.4 4.1-1.4L12 3Z"/><path d="m18 14 .8 2.2L21 17l-2.2.8L18 20l-.8-2.2L15 17l2.2-.8L18 14Z"/><?php break; ?>
<?php case ('repeat'): ?><path d="M17 2l4 4-4 4"/><path d="M3 11V9a3 3 0 0 1 3-3h15"/><path d="m7 22-4-4 4-4"/><path d="M21 13v2a3 3 0 0 1-3 3H3"/><?php break; ?>
<?php case ('professional'): ?><circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/><path d="M18 4h3v3"/><?php break; ?>
<?php case ('scissors'): ?><circle cx="6" cy="7" r="3"/><circle cx="6" cy="17" r="3"/><path d="m8.5 8.5 11 7.5M8.5 15.5l11-7.5"/><?php break; ?>
<?php case ('receipt'): ?><path d="M5 3h14v18l-2-1.5L15 21l-2-1.5L11 21l-2-1.5L5 21V3Z"/><path d="M9 8h6M9 12h6M9 16h4"/><?php break; ?>
<?php case ('box'): ?><path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/><?php break; ?>
<?php case ('finance'): ?><circle cx="12" cy="12" r="9"/><path d="M16 8h-6a2 2 0 0 0 0 4h4a2 2 0 0 1 0 4H8M12 6v12"/><?php break; ?>
<?php case ('account'): ?><circle cx="12" cy="12" r="9"/><circle cx="12" cy="9" r="3"/><path d="M7.5 18a5 5 0 0 1 9 0"/><?php break; ?>
<?php case ('shield'): ?><path d="M12 3 20 6v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/><?php break; ?>
<?php case ('privacy'): ?><path d="M12 2a5 5 0 0 0-5 5v3H5v11h14V10h-2V7a5 5 0 0 0-5-5Z"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/><?php break; ?>
<?php case ('settings'): ?><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21H9.6v-.1A1.7 1.7 0 0 0 8.2 19.3a1.7 1.7 0 0 0-1.8.4l-.07.06-2.83-2.83.06-.06A1.7 1.7 0 0 0 3.9 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1.1-.4H2v-4h.2A1.7 1.7 0 0 0 3.8 8.2a1.7 1.7 0 0 0-.4-1.8l-.06-.07L6.17 3.5l.06.06A1.7 1.7 0 0 0 8.1 3.9a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1.1V2h4v.2A1.7 1.7 0 0 0 15 3.8a1.7 1.7 0 0 0 1.8-.4l.07-.06 2.83 2.83-.06.06A1.7 1.7 0 0 0 19.3 8a1.7 1.7 0 0 0 .6 1 1.7 1.7 0 0 0 1.1.4h.2v4H21a1.7 1.7 0 0 0-1.6 1.6Z"/><?php break; ?>
<?php case ('rocket'): ?><path d="M14 4c3-3 6-2 6-2s1 3-2 6l-5 5-5-5 6-4Z"/><path d="m8 8-4 1-2 3 6 1M13 13l1 6-3 2-1-5M15 9l-6 6"/><?php break; ?>
<?php case ('menu'): ?><path d="M4 7h16M4 12h16M4 17h16"/><?php break; ?>
<?php case ('close'): ?><path d="m6 6 12 12M18 6 6 18"/><?php break; ?>
<?php case ('logout'): ?><path d="M10 17l5-5-5-5M15 12H3"/><path d="M14 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/><?php break; ?>
<?php default: ?><circle cx="12" cy="12" r="9"/><?php endswitch; ?>
</svg>
<?php /**PATH D:\Projetos\01_Ativos\PRUMO\resources\views\components\icon.blade.php ENDPATH**/ ?>