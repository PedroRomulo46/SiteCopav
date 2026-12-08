@extends('layouts.layout')

@section('title', 'Gerenciar Administradores')

@section('conteudo')

<nav class="flex items-center text-sm mb-6 text-gray-600 dark:text-gray-400" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-2">
        <li class="inline-flex items-center">
            <a href="{{ route('home') }}" class="hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">Início</a>
        </li>
        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#1B4D3E] dark:hover:text-emerald-400 transition-colors">Painel Administrativo</a>
        </li>
        <li class="inline-flex items-center space-x-2">
            <span class="material-symbols-outlined text-gray-400 dark:text-gray-500 text-sm leading-none">chevron_right</span>
            <span class="font-semibold text-gray-800 dark:text-gray-100 leading-none">@yield('title')</span>
        </li>
    </ol>
</nav>

<div class="w-full max-w-7xl mx-auto space-y-6 text-left">

    @if(session('sucesso'))
        <div class="p-4 bg-emerald-50 dark:bg-emerald-950/50 border-l-4 border-emerald-600 dark:border-emerald-400 text-emerald-800 dark:text-emerald-200 rounded-r-md flex items-center justify-between shadow-sm">
            <span>{{ session('sucesso') }}</span>
            <button type="button" onclick="this.parentElement.remove()" class="text-sm font-bold cursor-pointer">✕</button>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 bg-red-50 dark:bg-red-950/50 border-l-4 border-red-500 text-red-700 dark:text-red-300 rounded-r-md text-sm">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm">
        <h1 class="text-2xl font-bold text-gray-800 dark:text-gray-100">Administradores do Sistema</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Promova usuários existentes ou cadastre novos administradores.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Promover usuário existente --}}
        <div class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Promover usuário existente</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Informe o e-mail de uma conta já cadastrada para conceder acesso administrativo.
            </p>

            <form action="{{ route('admin.admins.promover') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="email_promover" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">E-mail do usuário</label>
                    <input
                        id="email_promover"
                        type="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        placeholder="usuario@exemplo.com"
                        class="w-full p-3 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none focus:border-[#236350] dark:focus:border-emerald-400"
                    >
                </div>

                <button type="submit" class="btn-copav px-4 py-2.5 rounded-lg text-sm font-semibold text-white cursor-pointer">
                    Tornar Administrador
                </button>
            </form>
        </div>

        {{-- Criar novo admin --}}
        <div class="bg-white dark:bg-[#111827] p-6 rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm space-y-4">
            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">Cadastrar novo administrador</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                Crie uma nova conta diretamente com permissões de administrador.
            </p>

            <form action="{{ route('admin.admins.criar') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label for="nome_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Nome</label>
                    <input
                        id="nome_admin"
                        type="text"
                        name="nome"
                        value="{{ old('nome') }}"
                        required
                        class="w-full p-2.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none focus:border-[#236350] dark:focus:border-emerald-400"
                    >
                </div>

                <div>
                    <label for="email_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">E-mail</label>
                    <input
                        id="email_admin"
                        type="email"
                        name="email"
                        required
                        class="w-full p-2.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none focus:border-[#236350] dark:focus:border-emerald-400"
                    >
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="password_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Senha</label>
                        <input
                            id="password_admin"
                            type="password"
                            name="password"
                            required
                            class="w-full p-2.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none focus:border-[#236350] dark:focus:border-emerald-400"
                        >
                    </div>

                    <div>
                        <label for="password_confirmation_admin" class="block text-sm font-medium text-gray-700 dark:text-gray-200 mb-1">Confirmar senha</label>
                        <input
                            id="password_confirmation_admin"
                            type="password"
                            name="password_confirmation"
                            required
                            class="w-full p-2.5 rounded-lg text-sm bg-white dark:bg-[#161f30] text-gray-800 dark:text-gray-100 border border-gray-300 dark:border-[#273449] outline-none focus:border-[#236350] dark:focus:border-emerald-400"
                        >
                    </div>
                </div>

                <button type="submit" class="btn-copav px-4 py-2.5 rounded-lg text-sm font-semibold text-white cursor-pointer">
                    Criar Administrador
                </button>
            </form>
        </div>
    </div>

    {{-- Lista de administradores atuais --}}
    <div class="bg-white dark:bg-[#111827] rounded-2xl border border-gray-200 dark:border-[#273449] shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-[#273449]">
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">Administradores ativos ({{ $admins->count() }})</h2>
        </div>

        <div class="divide-y divide-gray-100 dark:divide-[#273449]">
            @foreach($admins as $admin)
                <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <p class="font-bold text-gray-900 dark:text-gray-100">
                            {{ $admin->nome }}
                            @if((int) $admin->id === (int) auth()->id())
                                <span class="ml-2 text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Você</span>
                            @endif
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $admin->email }}</p>
                    </div>

                    @if((int) $admin->id !== (int) auth()->id())
                        <form action="{{ route('admin.admins.remover', $admin) }}" method="POST" onsubmit="return confirm('Remover privilégio de administrador deste usuário?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-50 text-red-700 hover:bg-red-100 dark:bg-red-950/50 dark:text-red-300 transition-colors cursor-pointer">
                                Remover acesso
                            </button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection