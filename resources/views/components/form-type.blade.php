@props(['doc'])
<span {{ $attributes->class(['inline-flex items-center rounded-md px-1.5 py-0.5 text-[11.5px] font-medium whitespace-nowrap ring-1 ring-inset', $doc->form_type === 'major' ? 'bg-red-50 text-red-700 ring-red-600/15 dark:bg-red-400/10 dark:text-red-300 dark:ring-red-400/25' : 'bg-surface-3 text-fg-2 ring-line']) }}>{{ $doc->formLabel() }}</span>
