{{--
    Spacing and label rules for the seller service-attribute forms. Those
    pages were written against the old dashboard stylesheet; buyer-master
    loads theme-two/css/buyer_dashboard.css, which styles .form--control
    but has no rules for the wrappers around it (.single-info-input,
    .single-settings, .input-title, the margin-* utilities), so the fields
    rendered correctly but with no space or label weight between them.
--}}
<style>
    .dashboard__inner .margin-top-10 { margin-top: 10px; }
    .dashboard__inner .margin-top-20 { margin-top: 20px; }
    .dashboard__inner .margin-top-30 { margin-top: 30px; }
    .dashboard__inner .margin-top-40 { margin-top: 32px; }
    .dashboard__inner .margin-top-50 { margin-top: 40px; }
    .dashboard__inner .margin-bottom-10 { margin-bottom: 10px; }
    .dashboard__inner .margin-bottom-30 { margin-bottom: 30px; }

    .dashboard__inner .dashboard-settings { margin-bottom: 8px; }

    .dashboard__inner .single-settings {
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #eef0f3;
        border-radius: 10px;
        background: #fff;
    }

    .dashboard__inner .single-info-input,
    .dashboard__inner .single-dashboard-input { margin-bottom: 18px; }

    .dashboard__inner .input-title,
    .dashboard__inner .dashboard-input-title {
        display: block;
        font-size: 14px;
        font-weight: 600;
        color: #1f2733;
        margin-bottom: 8px;
    }

    .dashboard__inner .btn-wrapper {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        margin-top: 12px;
    }
</style>
