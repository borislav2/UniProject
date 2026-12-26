{{-- AI agents service, the first visual: Kreo and two colleagues. $v = g_vis.hero. --}}
@include('partials.g.svc.still', ['base' => 'team-' . (app()->getLocale() === 'en' ? 'en' : 'bg'), 'wide' => 1200, 'narrow' => 600, 'height' => 720, 'label' => $v['label']])
