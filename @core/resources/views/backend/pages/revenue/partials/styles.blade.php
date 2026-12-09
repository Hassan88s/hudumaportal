<style>
    /*
     * Revenue reports. The admin theme gives us dark cards and little else,
     * so the report language is defined here: one accent (the brand orange),
     * borders instead of extra fills, and numbers in a tabular figure so
     * columns line up down the page.
     */
    .hp-rep {
        --hp-accent: var(--main-color-one, #FF6B2C);
        --hp-line: rgba(255, 255, 255, .09);
        --hp-line-soft: rgba(255, 255, 255, .05);
        --hp-dim: rgba(255, 255, 255, .55);
        --hp-dimmer: rgba(255, 255, 255, .35);
        --hp-up: #35c57f;
        --hp-down: #ff6b6b;
    }
    .hp-rep .card { border: 1px solid var(--hp-line); }
    .hp-rep__num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    /* ---- header ---- */
    .hp-rep__head { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 16px; justify-content: space-between; }
    .hp-rep__title { font-size: 22px; font-weight: 600; margin: 0 0 4px; }
    .hp-rep__sub { font-size: 13px; color: var(--hp-dim); margin: 0; }

    /* ---- tabs ---- */
    .hp-rep__tabs { display: flex; gap: 2px; border-bottom: 1px solid var(--hp-line); margin: 20px 0 0; }
    .hp-rep__tab {
        padding: 10px 18px;
        font-size: 14px;
        font-weight: 500;
        color: var(--hp-dim);
        border-bottom: 2px solid transparent;
        margin-bottom: -1px;
        white-space: nowrap;
    }
    .hp-rep__tab:hover { color: #fff; }
    .hp-rep__tab.is-active { color: #fff; border-bottom-color: var(--hp-accent); }

    /* ---- period toolbar ---- */
    .hp-rep__bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px;
        justify-content: space-between;
        padding: 14px 0 0;
    }
    .hp-rep__pills { display: flex; flex-wrap: wrap; gap: 6px; }
    .hp-rep__pill {
        padding: 6px 14px;
        font-size: 13px;
        line-height: 1.4;
        border: 1px solid var(--hp-line);
        border-radius: 6px;
        color: var(--hp-dim);
        white-space: nowrap;
    }
    .hp-rep__pill:hover { color: #fff; border-color: rgba(255, 255, 255, .25); }
    .hp-rep__pill.is-active {
        background: var(--hp-accent);
        border-color: var(--hp-accent);
        color: #fff;
        font-weight: 500;
    }
    .hp-rep__dates { display: flex; align-items: center; gap: 8px; }
    .hp-rep__dates .form-control { width: auto; min-width: 140px; height: 34px; padding: 4px 10px; font-size: 13px; }
    .hp-rep__dates label { font-size: 12px; color: var(--hp-dimmer); margin: 0; }

    /* ---- stat strip ---- */
    .hp-rep__stats { display: flex; flex-wrap: wrap; }
    .hp-rep__stat { flex: 1 1 200px; padding: 4px 24px; border-left: 1px solid var(--hp-line); }
    .hp-rep__stat:first-child { border-left: 0; padding-left: 0; }
    .hp-rep__stat-label {
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: var(--hp-dimmer);
        margin-bottom: 6px;
    }
    .hp-rep__stat-value { font-size: 24px; font-weight: 600; line-height: 1.25; color: #fff; }
    .hp-rep__stat-value.is-lead { font-size: 30px; }
    .hp-rep__stat-foot { font-size: 12px; color: var(--hp-dim); margin-top: 5px; }
    .hp-rep__delta { font-size: 12px; font-weight: 600; }
    .hp-rep__delta.is-up { color: var(--hp-up); }
    .hp-rep__delta.is-down { color: var(--hp-down); }

    /* ---- callout ---- */
    .hp-rep__note {
        display: flex;
        gap: 10px;
        align-items: flex-start;
        margin-top: 18px;
        padding: 12px 14px;
        font-size: 13px;
        line-height: 1.5;
        border: 1px solid var(--hp-line);
        border-left: 3px solid var(--hp-accent);
        border-radius: 4px;
        color: var(--hp-dim);
    }
    .hp-rep__note i { color: var(--hp-accent); margin-top: 2px; }
    .hp-rep__note strong { color: #fff; font-weight: 600; }

    /* ---- ranked sources ---- */
    .hp-rep__rank { list-style: none; margin: 0; padding: 0; }
    .hp-rep__rank li { padding: 13px 0; border-bottom: 1px solid var(--hp-line-soft); }
    .hp-rep__rank li:last-child { border-bottom: 0; padding-bottom: 0; }
    .hp-rep__rank-top { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; }
    /* The theme dims text inside a list; these are headings in their own
       right, so state the colour rather than inherit a muted one. */
    .hp-rep__rank-name { font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 8px; color: #fff; }
    .hp-rep__swatch { width: 9px; height: 9px; border-radius: 2px; flex: 0 0 9px; }
    .hp-rep__rank-value { font-size: 14px; font-weight: 600; white-space: nowrap; color: #fff; }
    .hp-rep__rank-note { font-size: 12px; color: var(--hp-dimmer); margin-top: 3px; }
    .hp-rep__track { height: 4px; border-radius: 2px; background: rgba(255, 255, 255, .07); margin-top: 8px; overflow: hidden; }
    .hp-rep__track span { display: block; height: 100%; border-radius: 2px; }
    .hp-rep__rank li.is-idle .hp-rep__rank-name,
    .hp-rep__rank li.is-idle .hp-rep__rank-value { color: var(--hp-dimmer); font-weight: 400; }

    /* ---- charts ---- */
    .hp-rep__donut { position: relative; height: 260px; }
    .hp-rep__trend { position: relative; height: 330px; }

    /* ---- tables ---- */
    .hp-rep__table { width: 100%; margin: 0; }
    .hp-rep__table th,
    .hp-rep__table td { padding: 12px 14px; border-top: 1px solid var(--hp-line-soft); vertical-align: middle; }
    .hp-rep__table thead th {
        border-top: 0;
        border-bottom: 1px solid var(--hp-line);
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: var(--hp-dimmer);
        white-space: nowrap;
    }
    .hp-rep__table tbody tr:hover { background: rgba(255, 255, 255, .025); }
    .hp-rep__table tbody td { color: rgba(255, 255, 255, .88); }
    .hp-rep__table tbody td.is-num { color: #fff; }
    .hp-rep__table tfoot th {
        border-top: 1px solid var(--hp-line);
        font-size: 13px;
        font-weight: 600;
        white-space: nowrap;
    }
    .hp-rep__table .is-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .hp-rep__table .is-idle td { color: var(--hp-dimmer); }
    /* A sorted column is marked on the header rather than with an arrow
       glyph that would shift the heading's width as it moves. */
    .hp-rep__sort { color: inherit; display: inline-flex; align-items: center; gap: 5px; }
    .hp-rep__sort:hover { color: #fff; }
    .hp-rep__sort.is-active { color: var(--hp-accent); }

    /* ---- seller cell ---- */
    .hp-rep__person { display: flex; align-items: center; gap: 11px; min-width: 190px; }
    .hp-rep__avatar {
        width: 34px; height: 34px; flex: 0 0 34px;
        border-radius: 50%; object-fit: cover;
        background: rgba(255, 255, 255, .08);
    }
    .hp-rep__person-name { font-size: 13.5px; font-weight: 500; line-height: 1.3; }
    .hp-rep__person-sub { font-size: 11.5px; color: var(--hp-dimmer); }

    .hp-rep__search { display: flex; gap: 8px; align-items: center; }
    .hp-rep__search .form-control { height: 34px; min-width: 220px; font-size: 13px; }

    .hp-rep__empty { padding: 48px 16px; text-align: center; color: var(--hp-dim); }
    .hp-rep__empty i { font-size: 32px; display: block; margin-bottom: 10px; opacity: .5; }

    @media (max-width: 767px) {
        .hp-rep__stat { flex-basis: 50%; padding: 10px 14px; border-left: 0; }
        .hp-rep__stat:first-child { padding-left: 14px; }
        .hp-rep__bar { gap: 12px; }
        .hp-rep__dates { width: 100%; }
        .hp-rep__dates .form-control { min-width: 0; flex: 1 1 auto; }
    }
</style>
