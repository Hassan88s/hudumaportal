@extends('frontend.user.buyer.buyer-master')
@section('site-title')
    {{ __('Live Chat') }}
@endsection

@section('style')
<style>
/* ------------------------------------------------------------------
   Chat inbox. Two panes that fill the dashboard body: people on the
   left, the open conversation on the right. Everything is namespaced
   hp-chat / hp-thread so it cannot leak into the rest of the theme.
   ------------------------------------------------------------------ */
.hp-chat {
    --hp-brand: var(--main-color-one, #2163b3);
    --hp-line: var(--border-color, #eaecf0);
    --hp-ink: var(--heading-color, #333);
    --hp-mute: var(--paragraph-color, #667085);
    --hp-surface: #f7f9fc;

    display: flex;
    height: calc(100vh - 200px);
    min-height: 520px;
    background: #fff;
    border: 1px solid var(--hp-line);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(16, 24, 40, .05);
}

/* ---------------- people ---------------- */
.hp-chat__list {
    width: 320px;
    flex: 0 0 320px;
    border-right: 1px solid var(--hp-line);
    display: flex;
    flex-direction: column;
    min-height: 0;
    background: #fff;
}
.hp-chat__list-head {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 18px 20px 12px;
}
.hp-chat__list-head h4 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    color: var(--hp-ink);
}
.hp-chat__count {
    font-size: 12px;
    font-weight: 600;
    color: var(--hp-brand);
    background: rgba(33, 99, 179, .1);
    border-radius: 20px;
    padding: 2px 9px;
}
.hp-chat__search {
    position: relative;
    padding: 0 20px 14px;
}
.hp-chat__search i {
    position: absolute;
    left: 33px;
    top: 11px;
    font-size: 16px;
    color: var(--hp-mute);
}
.hp-chat__search input {
    width: 100%;
    height: 38px;
    border: 1px solid var(--hp-line);
    border-radius: 8px;
    background: var(--hp-surface);
    padding: 0 12px 0 36px;
    font-size: 14px;
    color: var(--hp-ink);
    outline: none;
}
.hp-chat__search input:focus {
    border-color: var(--hp-brand);
    background: #fff;
}

.hp-chat__people {
    list-style: none;
    margin: 0;
    padding: 0 10px 14px;
    overflow-y: auto;
    flex: 1 1 auto;
    min-height: 0;
}
.hp-chat__person { margin: 0 0 2px; }
.hp-chat__person-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 10px;
    border-radius: 10px;
    text-decoration: none;
    transition: background .15s ease;
}
.hp-chat__person-link:hover { background: var(--hp-surface); }
.hp-chat__person.is-active .hp-chat__person-link { background: rgba(33, 99, 179, .08); }

.hp-chat__avatar {
    position: relative;
    flex: 0 0 44px;
    width: 44px;
    height: 44px;
}
.hp-chat__avatar img {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    background: var(--hp-surface);
}
.hp-chat__dot {
    position: absolute;
    right: 0;
    bottom: 1px;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #c3c8d2;
    border: 2px solid #fff;
}
.hp-chat__dot.is-online { background: #12b76a; }

.hp-chat__person-main { flex: 1 1 auto; min-width: 0; }
.hp-chat__person-top {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 8px;
}
.hp-chat__person-name {
    font-size: 14.5px;
    font-weight: 600;
    color: var(--hp-ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hp-chat__person-time {
    font-size: 11.5px;
    color: var(--hp-mute);
    white-space: nowrap;
    flex: 0 0 auto;
}
.hp-chat__person-bottom {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 2px;
}
.hp-chat__preview {
    flex: 1 1 auto;
    font-size: 13px;
    color: var(--hp-mute);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* waiting to be read */
.hp-chat__badge {
    flex: 0 0 auto;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 10px;
    background: var(--hp-brand);
    color: #fff;
    font-size: 11.5px;
    font-weight: 700;
    line-height: 20px;
    text-align: center;
}
.hp-chat__person.is-unread .hp-chat__person-name { font-weight: 700; }
.hp-chat__person.is-unread .hp-chat__preview { color: var(--hp-ink); font-weight: 500; }
.hp-chat__person.is-unread .hp-chat__person-time { color: var(--hp-brand); font-weight: 600; }

.hp-chat__blank {
    padding: 30px 24px;
    text-align: center;
    color: var(--hp-mute);
    font-size: 13.5px;
    line-height: 1.6;
}
.hp-chat__blank i { font-size: 30px; display: block; margin-bottom: 8px; opacity: .45; }

/* ---------------- conversation ---------------- */
.hp-chat__thread {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: var(--hp-surface);
}
/* chat.js shows the cloned panel with an inline display:block */
.hp-chat__thread .chat_box {
    display: flex !important;
    flex-direction: column;
    height: 100% !important;
    min-height: 0;
    float: none !important;
    width: 100%;
}
#chat_box { display: none !important; }

.hp-chat__placeholder {
    margin: auto;
    text-align: center;
    padding: 24px;
    color: var(--hp-mute);
}
.hp-chat__placeholder i { font-size: 46px; opacity: .3; display: block; margin-bottom: 12px; }
.hp-chat__placeholder h5 { font-size: 16px; font-weight: 600; color: var(--hp-ink); margin: 0 0 4px; }
.hp-chat__placeholder p { margin: 0; font-size: 13.5px; }

.hp-thread__head {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 20px;
    background: #fff;
    border-bottom: 1px solid var(--hp-line);
    flex: 0 0 auto;
}
.hp-thread__back {
    display: none;
    background: none;
    border: 0;
    font-size: 20px;
    color: var(--hp-ink);
    padding: 0 2px;
    line-height: 1;
}
.hp-thread__avatar {
    position: relative;
    margin: 0;
    flex: 0 0 42px;
    width: 42px;
    height: 42px;
}
.hp-thread__avatar img {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    background: var(--hp-surface);
}
.hp-thread__avatar .notification__dots {
    position: absolute;
    right: 0;
    bottom: 1px;
    width: 11px;
    height: 11px;
    border-radius: 50%;
    background: #c3c8d2;
    border: 2px solid #fff;
}
.hp-thread__avatar .notification__dots.active { background: #12b76a; }
.hp-thread__who { min-width: 0; }
.hp-thread__name { margin: 0; font-size: 15.5px; font-weight: 600; line-height: 1.3; }
.hp-thread__name a { color: var(--hp-ink); text-decoration: none; }
.hp-thread__status { margin: 0; font-size: 12.5px; color: var(--hp-mute); }
.hp-thread__status.is-online { color: #12b76a; }

/* message history */
.hp-thread__body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto;
    padding: 20px 22px;
}
.hp-thread__body .loader { display: block; text-align: center; margin: 20px auto; color: var(--hp-mute); }
.hp-thread__body .no-more-messages {
    font-size: 12px;
    color: var(--hp-mute);
    padding: 6px 0 12px;
}

/* Bubbles.
   Two different markups land in this area and they name the sides the
   OPPOSITE way round, so each is matched explicitly rather than by
   .msg_sent / .msg_receive alone:

     server render (chat_wrapper__details__inner__chat)
         mine = .base_receive      theirs = .base_sent
     live append from chat.js (conversation-wrapper-flex)
         mine = .base_sent         theirs = .base_receive            */

.hp-thread__body .chat_wrapper__details__inner__chat,
.hp-thread__body .conversation-wrapper-flex { margin-bottom: 14px; }

.hp-thread__body .chat_wrapper__details__inner__chat__flex,
.hp-thread__body .conversation-wrapper-flex {
    display: flex;
    /* buyer_dashboard.css reverses this row, which turns flex-end into the
       left edge; it wins on specificity, so override it outright */
    flex-direction: row !important;
    /* top-aligned: the timestamp lives inside the bubble block, so bottom
       alignment would park the avatar beside the time rather than the words */
    align-items: flex-start;
    gap: 9px;
}

/* my own messages sit on the right, without my own face next to them */
.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .chat_wrapper__details__inner__chat__flex,
.hp-thread__body .conversation-wrapper-flex.base_sent { justify-content: flex-end; }

.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .chat_wrapper__details__inner__chat__thumb,
.hp-thread__body .conversation-wrapper-flex.base_sent .conversation-bg-thumb { display: none; }

/* the other person's avatar */
.hp-thread__body .chat_wrapper__details__inner__chat__thumb,
.hp-thread__body .conversation-bg-thumb {
    flex: 0 0 30px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    overflow: hidden;
    background: #dfe4ec center/cover no-repeat;
}
.hp-thread__body .chat_wrapper__details__inner__chat__thumb img,
.hp-thread__body .conversation-bg-thumb img {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    object-fit: cover;
}

/* Width cap goes on the direct child of the row only. The theme lets it
   grow to fill the row, which would defeat flex-end. */
.hp-thread__body .chat_wrapper__details__inner__chat__contents,
.hp-thread__body .conversation-message-contents {
    flex: 0 1 auto;
    min-width: 0;
    max-width: 72%;
}
.hp-thread__body .conversation-message-contents .messages { max-width: 100%; }

.hp-thread__body .messages br { display: none; }

.hp-thread__body .messages p {
    margin: 0;
    padding: 9px 14px;
    border-radius: 14px 14px 14px 4px;
    background: #fff;
    border: 1px solid var(--hp-line);
    color: var(--hp-ink);
    font-size: 14.5px;
    font-weight: 400;
    line-height: 1.5;
    display: inline-block;
    text-align: left;
    word-break: break-word;
    overflow-wrap: anywhere;
}
.hp-thread__body .messages p a { color: var(--hp-brand); text-decoration: underline; }

/* mine */
.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .messages p,
.hp-thread__body .conversation-wrapper-flex.base_sent .messages p {
    background: var(--hp-brand);
    border-color: var(--hp-brand);
    /* chat.js stamps an inline color:#333 on messages it appends live */
    color: #fff !important;
    border-radius: 14px 14px 4px 14px;
    margin-left: auto;
}
.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .messages p a,
.hp-thread__body .conversation-wrapper-flex.base_sent .messages p a { color: #fff; }

.hp-thread__body .messages img {
    max-width: 240px;
    border-radius: 12px;
    margin-top: 4px;
    display: block;
}
.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .messages img,
.hp-thread__body .conversation-wrapper-flex.base_sent .messages img { margin-left: auto; }

.hp-thread__body .messages time,
.hp-thread__body .chat_wrapper__details__inner__chat__contents__time {
    display: block;
    font-size: 11.5px;
    color: var(--hp-mute);
    margin-top: 4px;
    padding: 0 4px;
    text-align: left;
}
.hp-thread__body .chat_wrapper__details__inner__chat.base_receive .chat_wrapper__details__inner__chat__contents__time,
.hp-thread__body .conversation-wrapper-flex.base_sent .messages time { text-align: right; }

/* composer */
.hp-thread__foot {
    display: flex;
    align-items: flex-end;
    gap: 10px;
    padding: 12px 16px;
    background: #fff;
    border-top: 1px solid var(--hp-line);
    flex: 0 0 auto;
}
.hp-thread__attach { margin: 0; flex: 0 0 auto; }
.hp-thread__attach-label {
    display: flex;
    align-items: center;
    gap: 6px;
    margin: 0;
    height: 42px;
    padding: 0 12px;
    border: 1px solid var(--hp-line);
    border-radius: 8px;
    font-size: 13px;
    color: var(--hp-mute);
    cursor: pointer;
    max-width: 180px;
    white-space: nowrap;
    overflow: hidden;
}
.hp-thread__attach-label:hover { border-color: var(--hp-brand); color: var(--hp-brand); }
.hp-thread__attach-label input[type="file"] { display: none; }
.hp-thread__attach-label span { overflow: hidden; text-overflow: ellipsis; }

.hp-thread__input {
    flex: 1 1 auto;
    min-width: 0;
    min-height: 42px;
    max-height: 140px;
    resize: none;
    border: 1px solid var(--hp-line);
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 14.5px;
    line-height: 1.5;
    color: var(--hp-ink);
    background: #fff;
    outline: none;
}
.hp-thread__input:focus { border-color: var(--hp-brand); }

.hp-thread__send {
    flex: 0 0 auto;
    height: 42px;
    padding: 0 20px;
    border: 0;
    border-radius: 8px;
    background: var(--hp-brand);
    color: #fff;
    font-size: 14px;
    font-weight: 600;
    white-space: nowrap;
}
.hp-thread__send:hover { filter: brightness(1.08); }
.hp-thread__send:disabled { opacity: .5; cursor: not-allowed; }

/* ---------------- narrow screens ---------------- */
@media (max-width: 991px) {
    .hp-chat {
        height: calc(100vh - 140px);
        min-height: 440px;
    }
    .hp-chat__list {
        width: 100%;
        flex: 1 1 auto;
        border-right: 0;
    }
    .hp-chat__thread { display: none; }
    .hp-chat.is-thread-open .hp-chat__list { display: none; }
    .hp-chat.is-thread-open .hp-chat__thread { display: flex; }

    /* An open conversation takes the whole screen, the way a phone messaging
       app does. Sizing it inside the dashboard would push the box you type
       into below the fold, since the page header sits above it. */
    .hp-chat.is-thread-open {
        position: fixed;
        inset: 0;
        width: 100%;
        height: 100%;
        min-height: 0;
        border: 0;
        border-radius: 0;
        z-index: 1040;
    }
    .hp-thread__back { display: block; }
    .hp-thread__body .chat_wrapper__details__inner__chat__contents,
    .hp-thread__body .conversation-message-contents { max-width: 84%; }
    .hp-thread__attach-label span { display: none; }
    .hp-thread__attach-label { padding: 0 13px; }
}

@media (max-width: 575px) {
    /* the send label leaves no room to type, so stack the composer */
    .hp-thread__foot { flex-wrap: wrap; }
    .hp-thread__input { order: 1; flex: 1 0 100%; }
    .hp-thread__attach { order: 2; }
    .hp-thread__send { order: 3; margin-left: auto; padding: 0 18px; }
}
</style>
@endsection

@section('content')
<x-frontend.seller-buyer-preloader/>
@include('frontend.user.seller.partials.sidebar-two')
<div class="dashboard__right">
    @include('frontend.user.buyer.header.buyer-header')
    <div class="dashboard__body">
        <div class="dashboard__inner">

            <div class="hp-chat" id="app">
                <input type="hidden" id="current_user" value="{{ \Auth::user()->id }}" />

                <aside class="hp-chat__list">
                    <div class="hp-chat__list-head">
                        <h4>{{ __('Messages') }}</h4>
                        @if($contacts->count() > 0)
                            <span class="hp-chat__count">{{ $contacts->count() }}</span>
                        @endif
                    </div>

                    @if($contacts->count() > 0)
                        <div class="hp-chat__search">
                            <i class="las la-search"></i>
                            <label for="hpChatSearch" class="sr-only d-none">{{ __('Search conversations') }}</label>
                            <input type="text" id="hpChatSearch" autocomplete="off"
                                   placeholder="{{ __('Search conversations') }}">
                        </div>
                    @endif

                    <ul class="hp-chat__people" id="users">
                        @forelse($contacts as $contact)
                            @php
                                $person = $contact->user;
                                $display = $person->username ?: $person->name;
                                $avatar = get_attachment_image_by_id($person->image);
                                $avatarUrl = !empty($avatar) ? $avatar['img_url'] : asset('assets/frontend/img/user-no-image.png');
                                $statusText = $contact->is_online ? __('Active now') : __('Offline');

                                $last = $contact->last;
                                if ($last && $last->message) {
                                    $preview = \Illuminate\Support\Str::limit(strip_tags($last->message), 46);
                                } elseif ($last && $last->image) {
                                    $preview = __('Sent a photo');
                                } elseif ($last && $last->offermessage) {
                                    $preview = __('Sent a custom offer');
                                } else {
                                    $preview = __('No messages yet');
                                }
                                if ($last && $contact->mine) {
                                    $preview = __('You:') . ' ' . $preview;
                                }
                            @endphp
                            <li class="hp-chat__person chat_item {{ $contact->unread > 0 ? 'is-unread' : '' }}"
                                data-search="{{ \Illuminate\Support\Str::lower($display . ' ' . $person->name) }}">
                                <a href="javascript:void(0)" class="chat-toggle hp-chat__person-link"
                                   data-id="{{ $person->id }}"
                                   data-user="{{ $display }}"
                                   data-user_image="{{ $avatarUrl }}"
                                   data-user-status="{{ $statusText }}"
                                   data-online="{{ $contact->is_online ? 1 : 0 }}">
                                    <span class="hp-chat__avatar">
                                        <img src="{{ $avatarUrl }}" alt="">
                                        <span class="hp-chat__dot {{ $contact->is_online ? 'is-online' : '' }}"></span>
                                    </span>
                                    <span class="hp-chat__person-main">
                                        <span class="hp-chat__person-top">
                                            <span class="hp-chat__person-name">{{ $display }}</span>
                                            <time class="hp-chat__person-time">
                                                {{ $last ? $last->created_at->diffForHumans(null, true) : '' }}
                                            </time>
                                        </span>
                                        <span class="hp-chat__person-bottom">
                                            <span class="hp-chat__preview">{{ $preview }}</span>
                                            @if($contact->unread > 0)
                                                <span class="hp-chat__badge">{{ $contact->unread > 99 ? '99+' : $contact->unread }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </a>
                            </li>
                        @empty
                            <li class="hp-chat__blank">
                                <i class="las la-comments"></i>
                                {{ __('No conversations yet. When a buyer messages you about a service, the chat will appear here.') }}
                            </li>
                        @endforelse

                        <li class="hp-chat__blank" id="hpChatNoMatch" style="display:none">
                            {{ __('Nobody matches that search.') }}
                        </li>
                    </ul>

                </aside>

                {{-- chat.js replaces the contents of #chat-overlay with the open conversation --}}
                <section class="hp-chat__thread" id="chat-overlay">
                    <div class="hp-chat__placeholder">
                        <i class="las la-comment-dots"></i>
                        @if($contacts->count() > 0)
                            <h5>{{ __('Select a conversation') }}</h5>
                            <p>{{ __('Pick someone on the left to read and reply to your messages.') }}</p>
                        @else
                            <h5>{{ __('Nothing to read yet') }}</h5>
                            <p>{{ __('Buyers who message you about a service will show up here.') }}</p>
                        @endif
                    </div>
                </section>

                @include('livechat::frontend.seller.partials.chat-box-two')
            </div>

        </div>
    </div>
</div>
@endsection

@section('scripts')
@if(moduleExists("LiveChat"))
    <x-livechat.widget-js />
@endif
<script>
(function ($) {
    'use strict';

    var $shell = $('.hp-chat');

    /* ---- make links in messages clickable, including ones that arrive live ---- */
    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function linkifyNode(p) {
        if (p.dataset && p.dataset.linkified === '1') { return; }
        var txt = p.textContent || '';
        if (!/https?:\/\//i.test(txt)) { p.dataset.linkified = '1'; return; }
        p.innerHTML = escapeHtml(txt).replace(/\b(https?:\/\/[^\s<]+)/gi, function (url) {
            var clean = url.replace(/[.,;:!?)]+$/, '');
            return '<a href="' + clean + '" target="_blank" rel="noopener noreferrer">' + clean + '</a>';
        });
        p.dataset.linkified = '1';
    }
    /* Every line is stamped "name - 4 minutes ago". In a conversation between
       two people the name is already in the header and in the side the bubble
       sits on, so only the time is kept. */
    function trimStamp(el) {
        if (el.dataset && el.dataset.trimmed === '1') { return; }
        var txt = (el.textContent || '').trim();
        var bullet = txt.indexOf('•');
        if (bullet > -1) { el.textContent = txt.slice(bullet + 1).trim(); }
        el.dataset.trimmed = '1';
    }

    function scanAndLinkify(root) {
        if (!root || !root.querySelectorAll) { return; }
        root.querySelectorAll('.messages p').forEach(linkifyNode);
        root.querySelectorAll('.chat_wrapper__details__inner__chat__contents__time, .messages time')
            .forEach(trimStamp);
    }

    $(function () {
        scanAndLinkify(document.body);

        var overlay = document.getElementById('chat-overlay');
        if (overlay) {
            new MutationObserver(function (list) {
                list.forEach(function (m) {
                    m.addedNodes.forEach(function (n) {
                        if (n.nodeType === 1) { scanAndLinkify(n); }
                    });
                });
            }).observe(overlay, { childList: true, subtree: true });
        }
    });

    /* ---- opening a conversation ----
       chat.js builds the panel on this same click; the timeout lets it finish
       before the name, avatar state and presence text are filled in. */
    $(document).on('click', '.chat-toggle', function () {
        var $link = $(this);

        $('.hp-chat__person').removeClass('is-active');

        // the server marks these read as it loads them; clear the badge now
        // so the list does not keep claiming they are waiting
        $link.closest('.hp-chat__person')
             .addClass('is-active')
             .removeClass('is-unread')
             .find('.hp-chat__badge').remove();

        $shell.addClass('is-thread-open');

        setTimeout(function () {
            var $box = $('#chat_box_' + $link.attr('data-id'));
            var online = $link.attr('data-online') === '1';

            $box.find('.user_online_offline_status')
                .text($link.attr('data-user-status') || '')
                .toggleClass('is-online', online);
            $box.find('.hp-thread__avatar .notification__dots').toggleClass('active', online);
            $box.find('.chat_input').trigger('focus');
        }, 0);
    });

    $(document).on('click', '.js-chat-back', function () {
        $shell.removeClass('is-thread-open');
    });

    /* ---- composer ---- */
    $(document).on('input', '.chat_input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 140) + 'px';
        $(this).closest('.hp-thread__foot')
               .find('.hp-thread__send')
               .prop('disabled', $.trim(this.value) === '' && !hasAttachment());
    });

    function hasAttachment() {
        var input = document.getElementById('inputTag');
        return !!(input && input.files && input.files.length);
    }

    // Enter sends, Shift+Enter starts a new line.
    $(document).on('keydown', '.chat_input', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $(this).closest('.hp-thread__foot').find('.hp-thread__send').trigger('click');
        }
    });

    // Don't fire an empty send at the server.
    $(document).on('click', '.hp-thread__send', function (e) {
        var $box = $(this).closest('.chat_box');
        if ($.trim($box.find('.chat_input').val()) === '' && !hasAttachment()) {
            e.stopImmediatePropagation();
            e.preventDefault();
        }
    });

    // Name the chosen file, and reset the label once it has gone.
    $(document).on('change', '.new_image_add', function (e) {
        var name = e.target.files && e.target.files[0] ? e.target.files[0].name : '{{ __('Attach') }}';
        $('#uploadImage').text(name);
        $('.chat_input').trigger('input');
    });
    $(document).on('click', '.hp-thread__send', function () {
        setTimeout(function () {
            $('.new_image_add').val('');
            $('#uploadImage').text('{{ __('Attach') }}');
            $('.chat_input').each(function () { this.style.height = 'auto'; });
        }, 1000);
    });

    /* ---- search ---- */
    $(document).on('input', '#hpChatSearch', function () {
        var term = $.trim(this.value).toLowerCase();
        var shown = 0;

        $('#users .hp-chat__person').each(function () {
            var hit = term === '' || ($(this).data('search') + '').indexOf(term) !== -1;
            $(this).toggle(hit);
            if (hit) { shown++; }
        });

        $('#hpChatNoMatch').toggle(shown === 0);
    });

})(jQuery);
</script>
@endsection
