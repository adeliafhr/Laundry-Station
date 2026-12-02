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
                gap: 5px;
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .ls-pagination-nav .ls-page-item {
                margin: 0;
                padding: 0;
                list-style: none;
            }

            .ls-pagination-nav .ls-page-link {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 32px;
                height: 32px;
                padding: 0 10px;
                border: 1px solid #dce5f0;
                border-radius: 8px;
                background: #fff;
                color: #315b99;
                font-size: 11px;
                font-weight: 600;
                line-height: 1;
                text-decoration: none;
                transition: background .15s ease, border-color .15s ease, color .15s ease;
                box-sizing: border-box;
            }

            .ls-pagination-nav a.ls-page-link:hover {
                background: #eef4fd;
                border-color: #9cb8df;
                color: #1d3557;
            }

            .ls-pagination-nav .ls-page-link.is-active {
                background: #315b99;
                border-color: #315b99;
                color: #fff;
                font-weight: 700;
            }

            .ls-pagination-nav .ls-page-link.is-disabled {
                background: #f8fafc;
                border-color: #e6ecf4;
                color: #a3b2c6;
                cursor: not-allowed;
            }

            .ls-pagination-nav .ls-page-link.is-dots {
                border-color: transparent;
                background: transparent;
                color: #8193ad;
                min-width: 24px;
                padding: 0 4px;
            }

            .ls-pagination-nav .ls-page-link svg {
                width: 13px;
                height: 13px;
                display: block;
                flex-shrink: 0;
            }
        </style>
    @endonce

    <nav class="ls-pagination-nav" role="navigation" aria-label="Navigasi Halaman">
        <ul class="ls-pagination-list">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li class="ls-page-item" aria-disabled="true" aria-label="Sebelumnya">
                    <span class="ls-page-link is-disabled" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                            <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </li>
            @else
                <li class="ls-page-item">
                    <a class="ls-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya">
                        <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                            <path fill-rule="evenodd" d="M12.79 5.23a.75.75 0 01-.02 1.06L8.832 10l3.938 3.71a.75.75 0 11-1.04 1.08l-4.5-4.25a.75.75 0 010-1.08l4.5-4.25a.75.75 0 011.06.02z" clip-rule="evenodd" />
                        </svg>
                    </a>
                </li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li class="ls-page-item" aria-disabled="true">
                        <span class="ls-page-link is-dots">{{ $element }}</span>
                    </li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li class="ls-page-item" aria-current="page">
                                <span class="ls-page-link is-active">{{ $page }}</span>
                            </li>
                        @else
                            <li class="ls-page-item">
                                <a class="ls-page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li class="ls-page-item">
                    <a class="ls-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya">
                        <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                        </svg>
                    </a>
                </li>
            @else
                <li class="ls-page-item" aria-disabled="true" aria-label="Berikutnya">
                    <span class="ls-page-link is-disabled" aria-hidden="true">
                        <svg viewBox="0 0 20 20" fill="currentColor" width="13" height="13">
                            <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 01.02-1.06L11.168 10 7.23 6.29a.75.75 0 111.04-1.08l4.5 4.25a.75.75 0 010 1.08l-4.5 4.25a.75.75 0 01-1.06-.02z" clip-rule="evenodd" />
                        </svg>
                    </span>
                </li>
            @endif
        </ul>
    </nav>
@endif
