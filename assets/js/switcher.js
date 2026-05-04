jQuery(document).ready(function($) {
    var $toggleBtn = $('#qus-toggle-btn');
    var $popup = $('#qus-popup');
    var $closeBtn = $('#qus-close-btn');
    var $searchInput = $('#qus-search-input');
    var $roleFilter = $('#qus-role-filter');
    var $userList = $('#qus-user-list');
    var searchTimer;

    // Toggle popup
    $toggleBtn.on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        if ($popup.hasClass('qus-open')) {
            $popup.removeClass('qus-open');
        } else {
            $popup.addClass('qus-open');
            $searchInput.focus();
            if ($userList.is(':empty') || $userList.find('.qus-loading').length) {
                searchUsers();
            }
        }
    });

    // Close popup
    $(document).on('click', '#qus-close-btn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $popup.removeClass('qus-open');
    });

    // Close on click outside
    $(document).on('click', function(e) {
        if ($popup.hasClass('qus-open') && !$(e.target).closest('#qus-wrapper').length) {
            $popup.removeClass('qus-open');
        }
    });

    // Search users on input change
    $searchInput.on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
            searchUsers();
        }, 300);
    });

    // Search users on role change
    $roleFilter.on('change', function() {
        searchUsers();
    });

    // Keyboard Shortcut (Ctrl + Shift + S)
    $(document).on('keydown', function(e) {
        if (qusData.enableShortcut && e.ctrlKey && e.shiftKey && e.which === 83) { // 83 is 'S'
            e.preventDefault();
            $toggleBtn.trigger('click');
        }
    });

    // Switch user action
    $(document).on('click', '.qus-switch', function(e) {
        e.preventDefault();
        var userId = $(this).data('user-id');
        var userName = $(this).closest('.qus-user-item').find('.qus-user-name').text();

        if (confirm('Are you sure you want to switch to user: ' + userName + '?')) {
            switchUser(userId);
        }
    });

    function searchUsers() {
        var search = $searchInput.val();
        var role = $roleFilter.val();

        $userList.html('<div class="qus-loading"><div class="qus-spinner"></div><span>Loading users...</span></div>');

        $.post(qusData.ajaxUrl, {
            action: 'qus_search_users',
            nonce: qusData.nonce,
            search: search,
            role: role
        }, function(response) {
            if (response.success) {
                $userList.html(response.data);
            } else {
                $userList.html('<p class="qus-no-results">Error: ' + response.data + '</p>');
            }
        });
    }

    function switchUser(userId) {
        $popup.find('.qus-body').css('opacity', '0.5').css('pointer-events', 'none');
        
        $.post(qusData.ajaxUrl, {
            action: 'qus_switch_user',
            nonce: qusData.nonce,
            user_id: userId
        }, function(response) {
            if (response.success) {
                window.location.href = response.data.redirect;
            } else {
                alert('Error: ' + response.data);
                $popup.find('.qus-body').css('opacity', '1').css('pointer-events', 'auto');
            }
        });
    }
});
