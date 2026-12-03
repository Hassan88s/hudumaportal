{{--
    The four seller order screens were written for the old dashboard theme.
    buyer-master loads theme-two/css/buyer_dashboard.css only, which has no
    rules for the tab strip (.status-order-list), the action icons
    (.eye-icon, .print-icon, .dash-icon) or the status cells, so those parts
    rendered unstyled. These are the missing pieces, kept in one partial so
    all four pages stay identical.
--}}
<style>
    /* ---------- status tab strip ---------- */
    .order_tabs {
        border-bottom: 1px solid #eef0f3;
        margin-bottom: 4px;
    }

    .order_tabs__list {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        list-style: none;
        margin: 0;
        padding: 0;
    }

    .order_tabs__list li { margin: 0; }

    .order_tabs__list li a {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 10px 16px;
        font-size: 14px;
        font-weight: 600;
        color: #6b7280;
        border-bottom: 2px solid transparent;
        transition: color .15s ease, border-color .15s ease;
    }

    .order_tabs__list li a:hover { color: #1f2733; }

    .order_tabs__list li.active a {
        color: var(--main-color-one);
        border-bottom-color: var(--main-color-one);
    }

    .order_tabs__list li a .numbers {
        display: inline-block;
        min-width: 22px;
        padding: 1px 7px;
        border-radius: 999px;
        background: #f1f3f6;
        color: #6b7280;
        font-size: 12px;
        font-weight: 700;
        text-align: center;
        line-height: 1.6;
    }

    .order_tabs__list li.active a .numbers {
        background: var(--main-color-one);
        color: #fff;
    }

    /* ---------- action icons ---------- */
    .dashboard_table__main td .icon,
    .dashboard_table__main td .dash-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        margin-right: 4px;
        border-radius: 8px;
        background: #f1f3f6;
        color: #4b5563;
        font-size: 16px;
        transition: background .15s ease, color .15s ease;
    }

    .dashboard_table__main td a:hover .icon,
    .dashboard_table__main td a:hover .dash-icon {
        background: var(--main-color-one);
        color: #fff;
    }

    /* ---------- status cells ---------- */
    .dashboard_table__main td.order-active span,
    .dashboard_table__main td.order-deliver span,
    .dashboard_table__main td.completed span,
    .dashboard_table__main td.canceled span {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 999px;
        font-size: 12.5px;
        font-weight: 700;
        white-space: nowrap;
    }

    .dashboard_table__main td.order-active span   { background: #e7f6ef; color: #0f8a56; }
    .dashboard_table__main td.order-deliver span  { background: #ede9fe; color: #6d28d9; }
    .dashboard_table__main td.completed span      { background: #e0f2fe; color: #0369a1; }
    .dashboard_table__main td.canceled span       { background: #fee2e2; color: #b91c1c; }
</style>
