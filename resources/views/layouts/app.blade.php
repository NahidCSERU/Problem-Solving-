<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Problems') &middot; {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    @stack('styles')

    <style>
        :root {
            --bs-body-font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
        }

        body {
            background-color: #f6f7f9;
            color: #212529;
            font-family: var(--bs-body-font-family);
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background-color: var(--bs-primary);
            color: #fff;
            font-size: 1rem;
        }

        .card {
            --bs-card-border-radius: .75rem;
        }

        .thumb {
            width: 52px;
            height: 52px;
            object-fit: cover;
            border-radius: .5rem;
            border: 1px solid var(--bs-border-color);
            background-color: #eef1f4;
        }

        .thumb-lg {
            width: 72px;
            height: 72px;
            object-fit: cover;
            border-radius: .5rem;
            border: 1px solid var(--bs-border-color);
            background-color: #eef1f4;
        }

        .thumb-empty {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            font-size: 1.15rem;
        }

        .upload-zone {
            border: 1px dashed #ced4da;
            border-radius: .75rem;
            background-color: #fbfcfd;
            padding: 1.25rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: border-color .15s ease, background-color .15s ease;
        }

        .upload-zone:hover,
        .upload-zone:focus-visible {
            border-color: var(--bs-primary);
            background-color: #f3f8ff;
            outline: none;
        }

        .upload-zone.is-dragover {
            border-color: var(--bs-primary);
            background-color: #eaf3ff;
        }

        .upload-zone-icon {
            display: block;
            font-size: 1.6rem;
            color: #6c757d;
            margin-bottom: .35rem;
        }

        .upload-preview {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: .75rem;
        }

        .upload-item {
            position: relative;
            border: 1px solid var(--bs-border-color);
            border-radius: .6rem;
            background-color: #fff;
            overflow: hidden;
        }

        .upload-item-thumb {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100px;
            background-color: #eef1f4;
            border-bottom: 1px solid var(--bs-border-color);
        }

        .upload-item-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-item-body {
            padding: .5rem .6rem;
        }

        .upload-item-name {
            font-size: .8rem;
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .upload-item-size {
            font-size: .72rem;
            color: #6c757d;
        }

        .upload-item-remove {
            position: absolute;
            top: .35rem;
            right: .35rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px;
            height: 26px;
            padding: 0;
            border: 1px solid var(--bs-border-color);
            border-radius: 50%;
            background-color: rgba(255, 255, 255, .92);
            color: #dc3545;
            font-size: .7rem;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(0, 0, 0, .08);
        }

        .upload-item-remove:hover,
        .upload-item-remove:focus-visible {
            background-color: #dc3545;
            border-color: #dc3545;
            color: #fff;
            outline: none;
        }

        .upload-item-thumb video,
        .upload-item-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
            background-color: #000;
        }

        .media-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: .75rem;
        }

        .media-tile {
            display: flex;
            flex-direction: column;
            margin: 0;
            border: 1px solid var(--bs-border-color);
            border-radius: .6rem;
            background-color: #fff;
            overflow: hidden;
        }

        .media-video {
            display: block;
            width: 100%;
            aspect-ratio: 16 / 9;
            background-color: #000;
            object-fit: contain;
        }

        .media-image-btn {
            position: relative;
            display: block;
            width: 100%;
            padding: 0;
            border: 0;
            background-color: #eef1f4;
            cursor: zoom-in;
        }

        .media-image-btn img {
            display: block;
            width: 100%;
            height: 160px;
            object-fit: cover;
        }

        .media-image-hint {
            position: absolute;
            right: .45rem;
            bottom: .45rem;
            padding: .15rem .4rem;
            border-radius: .35rem;
            background-color: rgba(0, 0, 0, .55);
            color: #fff;
            font-size: .7rem;
        }

        .media-file {
            display: flex;
            align-items: center;
            gap: .5rem;
            min-height: 160px;
            padding: 1rem .75rem;
            background-color: #f8f9fa;
            color: #495057;
            font-size: .85rem;
            text-decoration: none;
        }

        .media-file i {
            font-size: 1.4rem;
            color: #dc3545;
        }

        .media-caption {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
            margin-top: auto;
            padding: .45rem .6rem;
            border-top: 1px solid var(--bs-border-color);
            font-size: .78rem;
        }

        .media-meta {
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            color: #6c757d;
            white-space: nowrap;
        }

        .section-label {
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #6c757d;
        }

        .meta {
            font-size: .85rem;
            color: #6c757d;
        }

        .navbar-brand {
            min-width: 0;
        }

        .brand-text {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .problem-snippet {
            max-width: clamp(100px, 36vw, 340px);
        }

        .problem-dates {
            font-size: .78rem;
            line-height: 1.5;
        }

        .action-group {
            gap: .25rem;
        }

        .col-id {
            width: 6.5rem;
        }

        .col-date {
            width: 6.5rem;
        }

        .col-actions {
            width: 7rem;
        }

        .problems-table {
            table-layout: fixed;
        }

        .nav-search {
            order: 4;
            width: 100%;
        }

        .nav-search .form-control {
            min-width: 0;
        }

        .nav-link-all {
            order: 2;
        }

        .nav-user {
            order: 3;
            margin-left: auto;
        }

        @media (min-width: 576px) {
            .nav-search {
                order: 3;
                width: auto;
                flex: 1 1 220px;
                max-width: 360px;
                margin-left: auto;
            }

            .nav-link-all {
                order: 2;
                margin-left: .25rem;
            }

            .nav-user {
                order: 4;
                margin-left: .25rem;
            }
        }

        .table thead th {
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .05em;
            text-transform: uppercase;
            color: #6c757d;
            white-space: nowrap;
        }

        /* Article (problem detail) styles */
        .article-title {
            font-size: clamp(1.75rem, 3.4vw, 2.6rem);
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: -.02em;
        }

        .article-card {
            position: relative;
            overflow: hidden;
        }

        .article-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--bs-primary), #74b9ff);
        }

        .article-image {
            width: 100%;
            max-height: 460px;
            object-fit: cover;
            border-radius: .75rem;
            border: 1px solid var(--bs-border-color);
        }

        .article-section-title {
            display: flex;
            align-items: center;
            gap: .55rem;
            font-size: .78rem;
            font-weight: 600;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #495057;
            margin-bottom: 1rem;
            padding-bottom: .65rem;
            border-bottom: 1px solid var(--bs-border-color);
        }

        .section-accent {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 3px;
            background-color: var(--bs-primary);
        }

        .section-accent-success {
            background-color: #198754;
        }

        .meta i {
            color: #adb5bd;
        }

        .image-zoom-btn {
            backdrop-filter: blur(6px);
        }

        .article-body {
            font-size: 1.03rem;
            line-height: 1.75;
            color: #2b3035;
        }

        .article-body > :last-child {
            margin-bottom: 0;
        }

        .article-body h1,
        .article-body h2,
        .article-body h3,
        .article-body h4 {
            font-size: 1.15rem;
            font-weight: 600;
            margin: 1.5rem 0 .75rem;
        }

        .article-body ul,
        .article-body ol {
            padding-left: 1.35rem;
        }

        .article-body li {
            margin-bottom: .35rem;
        }

        .article-body li[data-list="bullet"] {
            list-style-type: disc;
        }

        .article-body blockquote {
            border-left: 3px solid var(--bs-border-color);
            padding-left: 1rem;
            color: #6c757d;
            margin: 1rem 0;
        }

        .article-body pre {
            background: #f1f3f5;
            padding: .85rem 1rem;
            border-radius: .5rem;
            font-size: .9rem;
        }

        .article-body a {
            color: var(--bs-primary);
        }

        .modal-full-image {
            display: block;
            margin: 0 auto;
            max-width: 100%;
            max-height: 78vh;
            width: auto;
        }

        /* Rich text editor */
        .ql-toolbar.ql-snow {
            border-color: var(--bs-border-color);
            border-radius: .375rem .375rem 0 0;
            background-color: #fff;
            font-family: var(--bs-body-font-family);
        }

        .rich-editor.ql-container.ql-snow {
            border-color: var(--bs-border-color);
            border-radius: 0 0 .375rem .375rem;
            font-family: var(--bs-body-font-family);
            font-size: 1rem;
        }

        .rich-editor .ql-editor {
            min-height: 220px;
            line-height: 1.7;
            font-family: var(--bs-body-font-family);
        }

        /* Accounts, profiles and administration */
        .avatar-circle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background-image: linear-gradient(135deg, #e7f1ff, #f3e8ff);
            background-color: #e7f1ff;
            color: #4338ca;
            font-weight: 600;
            font-size: .95rem;
            letter-spacing: .02em;
            flex-shrink: 0;
        }

        .avatar-sm {
            width: 28px;
            height: 28px;
            font-size: .72rem;
        }

        .avatar-lg {
            width: 68px;
            height: 68px;
            font-size: 1.3rem;
        }

        .stat-card {
            position: relative;
            height: 100%;
            --stat-color: #64748b;
            --stat-tint: rgba(100, 116, 139, .10);
            --stat-ink: #111827;
            background-image: linear-gradient(140deg, var(--stat-tint) 0%, #fff 62%);
            border: 1px solid rgba(15, 23, 42, .06) !important;
            overflow: hidden;
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .stat-card::after {
            content: "";
            position: absolute;
            inset: 0 auto auto 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, var(--stat-color), rgba(255, 255, 255, 0) 85%);
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 .85rem 1.6rem rgba(15, 23, 42, .09) !important;
        }

        .stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 38px;
            height: 38px;
            border-radius: .6rem;
            background-color: #eef1f6;
            color: #495057;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .stat-card .stat-icon {
            background-color: var(--stat-tint);
            color: var(--stat-color);
        }

        .stat-value {
            font-size: 1.55rem;
            font-weight: 600;
            line-height: 1.15;
        }

        .stat-card .stat-value {
            color: var(--stat-ink);
        }

        .stat-card--primary {
            --stat-color: #4f46e5;
            --stat-tint: rgba(79, 70, 229, .12);
            --stat-ink: #4338ca;
        }

        .stat-card--info {
            --stat-color: #0284c7;
            --stat-tint: rgba(2, 132, 199, .12);
            --stat-ink: #0369a1;
        }

        .stat-card--success {
            --stat-color: #059669;
            --stat-tint: rgba(5, 150, 105, .12);
            --stat-ink: #047857;
        }

        .stat-card--warning {
            --stat-color: #d97706;
            --stat-tint: rgba(217, 119, 6, .14);
            --stat-ink: #b45309;
        }

        .stat-card--danger {
            --stat-color: #e11d48;
            --stat-tint: rgba(225, 29, 72, .10);
            --stat-ink: #be123c;
        }

        .stat-card--violet {
            --stat-color: #7c3aed;
            --stat-tint: rgba(124, 58, 237, .12);
            --stat-ink: #6d28d9;
        }

        .stat-card--slate {
            --stat-color: #475569;
            --stat-tint: rgba(71, 85, 105, .10);
            --stat-ink: #334155;
        }

        .dashboard-hero {
            position: relative;
            overflow: hidden;
            padding: 1.5rem;
            border: 1px solid rgba(79, 70, 229, .14);
            border-radius: 1rem;
            background:
                radial-gradient(130% 150% at 100% 0%, rgba(79, 70, 229, .16) 0%, rgba(79, 70, 229, 0) 58%),
                radial-gradient(90% 140% at 0% 100%, rgba(5, 150, 105, .12) 0%, rgba(5, 150, 105, 0) 62%),
                linear-gradient(120deg, #ffffff 0%, #f7f8ff 100%);
            box-shadow: 0 .5rem 1.4rem rgba(15, 23, 42, .05);
        }

        .dashboard-hero > * {
            position: relative;
            z-index: 1;
        }

        .profile-hero {
            border: 1px solid rgba(124, 58, 237, .12) !important;
            background-image:
                radial-gradient(120% 160% at 100% 0%, rgba(124, 58, 237, .12), rgba(124, 58, 237, 0) 60%),
                linear-gradient(120deg, #ffffff, #f8f7ff 100%);
        }

        .page-title-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: .8rem;
            background-image: linear-gradient(135deg, var(--pt-from, #eef2ff), var(--pt-to, #e0f2fe));
            color: var(--pt-ink, #4338ca);
            font-size: 1.15rem;
            flex-shrink: 0;
            box-shadow: inset 0 0 0 1px rgba(15, 23, 42, .05);
        }

        .page-title-icon--success {
            --pt-from: #ecfdf5;
            --pt-to: #d1fae5;
            --pt-ink: #047857;
        }

        .page-title-icon--violet {
            --pt-from: #f5f3ff;
            --pt-to: #ede9fe;
            --pt-ink: #6d28d9;
        }

        .page-title-icon--info {
            --pt-from: #f0f9ff;
            --pt-to: #e0f2fe;
            --pt-ink: #0369a1;
        }

        .page-title-icon--danger {
            --pt-from: #fff1f2;
            --pt-to: #ffe4e6;
            --pt-ink: #be123c;
        }

        .section-heading {
            display: inline-flex;
            align-items: center;
            gap: .5rem;
        }

        .section-heading::before {
            content: "";
            width: .55rem;
            height: .55rem;
            border-radius: 50%;
            background-color: var(--heading-color, #4f46e5);
            box-shadow: 0 0 0 3px var(--heading-halo, rgba(79, 70, 229, .16));
        }

        .section-heading--projects {
            --heading-color: #4f46e5;
            --heading-halo: rgba(79, 70, 229, .16);
        }

        .section-heading--learning {
            --heading-color: #059669;
            --heading-halo: rgba(5, 150, 105, .16);
        }

        .section-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: .5rem;
            background-color: var(--icon-tint, rgba(79, 70, 229, .12));
            color: var(--icon-color, #4f46e5);
            font-size: .85rem;
            flex-shrink: 0;
        }

        .section-icon--success {
            --icon-color: #059669;
            --icon-tint: rgba(5, 150, 105, .12);
        }

        .section-icon--info {
            --icon-color: #0284c7;
            --icon-tint: rgba(2, 132, 199, .12);
        }

        .section-icon--danger {
            --icon-color: #e11d48;
            --icon-tint: rgba(225, 29, 72, .10);
        }

        .section-icon--violet {
            --icon-color: #7c3aed;
            --icon-tint: rgba(124, 58, 237, .12);
        }

        .hover-lift {
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .hover-lift:hover {
            transform: translateY(-3px);
            box-shadow: 0 .85rem 1.6rem rgba(15, 23, 42, .09) !important;
        }

        .list-group-item {
            transition: background-color .15s ease;
        }

        .list-group-item:hover {
            background-color: #f8fafc;
        }

        @media (prefers-reduced-motion: reduce) {
            .stat-card,
            .hover-lift {
                transition: none;
            }

            .stat-card:hover,
            .hover-lift:hover {
                transform: none;
            }
        }

        .progress-thin {
            height: 6px;
            border-radius: 999px;
            background-color: #e9ecef;
        }

        .progress-thin .progress-bar {
            border-radius: 999px;
        }

        .progress-thin .progress-bar.bg-primary {
            background-image: linear-gradient(90deg, #4f46e5, #60a5fa);
        }

        .progress-thin .progress-bar.bg-success {
            background-image: linear-gradient(90deg, #059669, #34d399);
        }

        .auth-shell {
            max-width: 420px;
        }

        .list-row + .list-row {
            border-top: 1px solid var(--bs-border-color);
        }

        .col-code {
            width: 7rem;
        }

        .col-progress {
            width: 9rem;
        }

        .col-status {
            width: 7rem;
        }

        .permission-group-title {
            font-size: .72rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #6c757d;
            margin-bottom: .5rem;
        }

        @media (max-width: 575.98px) {
            .thumb {
                width: 42px;
                height: 42px;
            }

            .article-image {
                max-height: 260px;
            }

            .table > :not(caption) > * > * {
                padding-left: .5rem;
                padding-right: .5rem;
            }

            .table .btn-sm {
                padding-left: .45rem;
                padding-right: .45rem;
            }

            .ql-toolbar.ql-snow {
                padding: 6px;
            }

            .ql-toolbar.ql-snow .ql-formats {
                margin-right: 6px;
            }

            .rich-editor .ql-editor {
                min-height: 170px;
            }

            .modal-footer {
                flex-wrap: wrap;
                gap: .5rem;
            }

            .stat-value {
                font-size: 1.3rem;
            }

            .avatar-circle {
                width: 40px;
                height: 40px;
                font-size: .85rem;
            }

            .avatar-lg {
                width: 56px;
                height: 56px;
                font-size: 1.1rem;
            }
        }

        @media (max-width: 359.98px) {
            .thumb {
                width: 34px;
                height: 34px;
            }

            .table .btn-sm {
                padding-left: .3rem;
                padding-right: .3rem;
            }

            .action-group {
                gap: .125rem;
            }

            .col-id {
                width: 3.25rem;
            }

            .col-actions {
                width: 6rem;
            }

            .problem-snippet {
                max-width: 66px;
            }
        }

        .rich-editor .ql-editor.ql-blank::before {
            color: #adb5bd;
            font-style: normal;
        }
        .media-progress-overlay {
            position: fixed;
            inset: 0;
            z-index: 1080;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            background: rgba(15, 23, 42, 0.55);
        }

        .media-progress-card {
            width: 100%;
            max-width: 400px;
            padding: 1.25rem 1.5rem;
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
        }

        .media-progress-track {
            height: 0.5rem;
        }
    </style>
</head>
<body>
    <nav class="navbar bg-white border-bottom">
        <div class="container flex-wrap gap-2" style="max-width: 1100px;">
            <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold text-body me-2"
               href="{{ auth()->check() ? route('dashboard') : route('login') }}">
                <span class="brand-mark flex-shrink-0"><i class="bi bi-kanban"></i></span>
                <span class="fs-6 brand-text">Problem &amp; Solution Manager</span>
            </a>

            @auth
                <a href="{{ route('projects.index') }}" class="nav-link-all btn btn-sm btn-light border flex-shrink-0" aria-label="Projects">
                    <i class="bi bi-kanban"></i>
                    <span class="d-none d-lg-inline ms-1">Projects</span>
                </a>

                @if (auth()->user()->hasPermission('problems.view'))
                    <a href="{{ route('problems.index') }}" class="nav-link-all btn btn-sm btn-light border flex-shrink-0" aria-label="All problems">
                        <i class="bi bi-list-ul"></i>
                        <span class="d-none d-sm-inline ms-1">All problems</span>
                    </a>
                @endif

                <form class="nav-search" role="search" method="GET" action="{{ route('search.index') }}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" name="search" value="{{ request()->routeIs('search.index') ? request('search') : '' }}"
                               class="form-control" placeholder="Search projects &amp; problems"
                               aria-label="Search projects and problems by name or ID">
                        <button type="submit" class="btn btn-outline-secondary">Search</button>
                    </div>
                </form>

                <div class="dropdown nav-user">
                    <button class="btn btn-sm btn-light border d-flex align-items-center gap-2" type="button"
                            data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar-circle avatar-sm">{{ auth()->user()->initials() }}</span>
                        <span class="d-none d-sm-inline small fw-semibold">{{ auth()->user()->name }}</span>
                        <i class="bi bi-chevron-down small"></i>
                    </button>

                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="px-3 py-2">
                            <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                            <div class="text-muted small text-truncate" style="max-width: 220px;">{{ auth()->user()->email }}</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('dashboard') }}">
                                <i class="bi bi-grid-1x2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('projects.index') }}">
                                <i class="bi bi-kanban me-2"></i>Projects
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile.show') }}">
                                <i class="bi bi-person me-2"></i>My profile
                            </a>
                        </li>
                        @if (auth()->user()->hasPermission('problems.view'))
                            <li>
                                <a class="dropdown-item" href="{{ route('problems.index') }}">
                                    <i class="bi bi-list-ul me-2"></i>All problems
                                </a>
                            </li>
                        @endif

                        @if (auth()->user()->hasAnyPermission(['users.view', 'users.manage', 'roles.manage', 'projects.categories']))
                            <li><hr class="dropdown-divider"></li>
                            @if (auth()->user()->hasPermission('users.view'))
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.users.index') }}">
                                        <i class="bi bi-people me-2"></i>Employees
                                    </a>
                                </li>
                            @endif
                            @if (auth()->user()->hasPermission('roles.manage'))
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.roles.index') }}">
                                        <i class="bi bi-shield-lock me-2"></i>Roles
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.permissions.index') }}">
                                        <i class="bi bi-key me-2"></i>Permissions
                                    </a>
                                </li>
                            @endif
                            @if (auth()->user()->hasPermission('projects.categories'))
                                <li>
                                    <a class="dropdown-item" href="{{ route('admin.project-categories.index') }}">
                                        <i class="bi bi-tags me-2"></i>Project categories
                                    </a>
                                </li>
                            @endif
                        @endif

                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Log out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="btn btn-sm btn-primary ms-auto">Log in</a>
            @endauth
        </div>
    </nav>

    <main class="container py-4 py-lg-5" style="max-width: 1100px;">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="container pb-4 text-center text-muted small" style="max-width: 1100px;">
        Problem &amp; Solution Management System
    </footer>

    @include('partials.media-progress')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
