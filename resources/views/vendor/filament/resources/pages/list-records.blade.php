{{-- Custom override for sticky table headers on products list --}}

@extends('filament::resources.pages.list-records')

@section('table')
    <div style="overflow-x:auto; max-width:100vw;">
        <div style="overflow-y:auto; max-height:70vh;">
            <table class="fi-ta w-full">
                @if (isset($table))
                    {!! $table->render() !!}
                @endif
            </table>
        </div>
    </div>
@endsection
