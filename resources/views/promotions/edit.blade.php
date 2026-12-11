@extends('layouts.app')
@section('title','Edit Promotion')
@section('page_title','✏️ Edit Promotion')
@section('content')
@include('promotions._form')
@endsection
@push('scripts')
<script>
function promoForm(initialType) { return { promoType: initialType }; }
</script>
@endpush
