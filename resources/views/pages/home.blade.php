@extends('layouts.public')

@section('title', 'Beranda | Portal Digital Desa Jambu')

@section('content')
    @include('pages.home.sections.hero')
    @include('pages.home.sections.quick-links')
    @include('pages.home.sections.services')
    @include('pages.home.sections.announcements')
    @include('pages.home.sections.agendas')
    @include('pages.home.sections.news')
    @include('pages.home.sections.gallery')
    @include('pages.home.sections.village-profile')
    @include('pages.home.sections.contact')
@endsection
