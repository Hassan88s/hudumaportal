{{--
    Conversation panel template.

    chat.js clones this node, renames it #chat_box_<user id> and drops the copy
    into #chat-overlay, so every hook it reaches for has to live INSIDE this
    element: .chat-user, .panel-title .img-text img, .user_online_offline_status,
    .chat-area, .chat_input, .btn-chat, .to_user_id and #dashbaord_chat_form.
--}}
<div class="chat_box" id="chat_box" style="display: none">

    <div class="hp-thread__head">
        <button type="button" class="hp-thread__back js-chat-back" aria-label="{{ __('Back to conversations') }}">
            <i class="las la-arrow-left"></i>
        </button>

        <h3 class="panel-title hp-thread__avatar">
            <span class="img-text">
                <img class="user-image-avater" src="{{ asset('assets/frontend/img/static/user_profile.png') }}" alt="">
            </span>
            <span class="notification__dots"></span>
        </h3>

        <div class="hp-thread__who">
            <h4 class="hp-thread__name"><a href="javascript:void(0)" class="chat-user"></a></h4>
            <p class="hp-thread__status user_online_offline_status"></p>
        </div>
    </div>

    {{-- message history; chat.js fills and scrolls this --}}
    <div class="panel-body chat-area hp-thread__body"></div>

    <div class="hp-thread__foot">
        <form method="post" enctype="multipart/form-data" class="upload-frm hp-thread__attach" data-to-user-prefix="buyer" id="dashbaord_chat_form">
            <label for="inputTag" class="hp-thread__attach-label" title="{{ __('Attach an image') }}">
                <input type="file" name="image" class="new_image_add image" accept="image/png, image/gif, image/jpeg" id="inputTag" />
                <i class="fa-solid fa-paperclip"></i>
                <span id="uploadImage">{{ __('Attach') }}</span>
            </label>
        </form>

        <textarea class="form--control chat_input hp-thread__input" rows="1"
                  placeholder="{{ __('Write a message…') }}"></textarea>

        <button class="btn-chat chat_send_message_paper_button_new_design hp-thread__send" type="button"
                data-to-user="" data-to-user-prefix="buyer">{{ __('Send Message') }}</button>
    </div>

    <input type="hidden" class="to_user_id" value="" />
</div>
