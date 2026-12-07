@can('reportes.ver')
    <div class="pestanas-tipo">
        <a class="pestana-tipo {{ $activa === 'general' ? 'activa' : '' }}"
           href="{{ route('panel.reportes', request()->query()) }}">General</a>
        <a class="pestana-tipo {{ $activa === 'quejas' ? 'activa' : '' }}"
           href="{{ route('panel.reportes.quejas', request()->query()) }}">Quejas</a>
    </div>
@endcan