@extends('layouts.install', ['step' => 2])
@section('content')
<h2 class="card-title mb-1">{{ __('Database connection') }}</h2>
<p class="text-muted text-sm mb-4">{{ __('Create a MySQL database and user in cPanel → MySQL Databases, give the user ALL PRIVILEGES, then enter the details here.') }}</p>
<form method="POST" action="{{ route('install.database.save') }}" class="grid gap-4 sm:grid-cols-2">
    @csrf
    <x-field name="app_name" :label="__('Site name')" :value="config('app.name', 'Case Diary')" required class="sm:col-span-2"/>
    <x-field name="app_url" :label="__('Site URL')" :value="request()->getSchemeAndHttpHost()" required class="sm:col-span-2" :hint="__('The address people will open, e.g. https://diary.example.com')"/>
    <x-field name="db_host" :label="__('Database host')" value="localhost" required/>
    <x-field name="db_port" :label="__('Port')" value="3306" required/>
    <x-field name="db_database" :label="__('Database name')" required/>
    <x-field name="db_username" :label="__('Database username')" required/>
    <x-field name="db_password" type="password" :label="__('Database password')" class="sm:col-span-2"/>
    <div class="sm:col-span-2 flex justify-between">
        <a href="{{ route('install.welcome') }}" class="btn-outline">{{ __('Back') }}</a>
        <button class="btn-primary">{{ __('Test & save') }}</button>
    </div>
</form>
@endsection
