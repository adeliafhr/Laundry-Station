@if ($paginator->hasPages())
    @once
        <style>
            .ls-pagination-nav {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                width: 100%;
            }

            .ls-pagination-nav ul.ls-pagination-list {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .ls-pagination-nav .ls-page-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                height: 32px;
                padding: 0 12px;
                border: 1px solid #dce5f0;
                border-radius: 8px;
                background: #fff;
                color: #315b99;
                font-size: 11px;
                font-weight: 600;
                text-decoration: none;
            }

            .ls-pagination-nav a.ls-page-link:hover {
                background: #eef4fd;
                border-color: #9cb8df;
            }

            .ls-pagination-nav .ls-page-link.is-disabled {
                background: #f8fafc;
                border-color: #e6ecf4;
                color: #a3b2c6;
                cursor: not-allowed;
            }
        </style>
    @endonce

    <nav class="ls-pagination-nav" role="navigation" aria-label="Navigasi Halaman">
        <ul class="ls-pagination-list">
            @if ($paginator->onFirstPage())
                <li class="ls-page-item" aria-disabled="true">
                    <span class="ls-page-link is-disabled">Sebelumnya</span>
                </li>
            @else
                <li class="ls-page-item">
                    <a class="ls-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>
                </li>
            @endif

            @if ($paginator->hasMorePages())
                <li class="ls-page-item">
                    <a class="ls-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>
                </li>
            @else
                <li class="ls-page-item" aria-disabled="true">
                    <span class="ls-page-link is-disabled">Berikutnya</span>
                </li>
            @endif
        </ul>
    </nav>
@endif
