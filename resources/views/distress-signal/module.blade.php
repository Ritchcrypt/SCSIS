@extends('layouts.admin')

@section('title', 'Distress Signal | TabangNow')

@section('content')
<div class="mx-auto w-full max-w-4xl rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
    @include('distress-signal.create')
</div>
@endsection
