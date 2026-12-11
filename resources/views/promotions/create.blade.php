@extends('layouts.app')
@section('title','New Promotion')
@section('page_title','🎁 New Promotion')
@section('content')
@include('promotions._form')
@endsection
@push('scripts')
<script>
function promoForm(initialType) { return { promoType: initialType }; }
</script>
@endpush
