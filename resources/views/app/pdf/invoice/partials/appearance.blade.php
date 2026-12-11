<style>
    @if ($invoiceAppearance['paper_size'])
        @page { size: {{ $invoiceAppearance['paper_size'] }}; }
    @endif

    @if ($invoiceAppearance['font'] && ! App::isLocale('th'))
        body { font-family: "{{ $invoiceAppearance['font'] }}"; }
    @endif

    @if ($invoiceAppearance['accent_color'])
        .item-table-heading, .notes-label {
            color: {{ $invoiceAccentInk }};
        }

        @if ($banner)
            .header-container {
                background: {{ $invoiceAppearance['accent_color'] }};
            }

            .header-logo, .header-section-right {
                color: {{ \App\Support\InvoicePdfAppearance::headerTextColor($invoiceAppearance['accent_color']) }};
            }
        @else
            .header-logo { color: {{ $invoiceAccentInk }}; }
            .header-bottom-divider { border-top: 2px solid {{ $invoiceAppearance['accent_color'] }} !important; }
        @endif
    @endif

    .invoice-footer {
        clear: both;
        margin: 24px 0 0;
        padding-top: 10px;
        border-top: 1px solid #e8e8e8;
        color: #595959;
        font-size: 10px;
        line-height: 1.4;
        text-align: center;
        overflow-wrap: break-word;
    }
</style>

@if (App::isLocale('th'))
    @include('app.pdf.locale.th', ['preferred_font' => $invoiceAppearance['font'], 'embed_fonts' => true])
@endif
