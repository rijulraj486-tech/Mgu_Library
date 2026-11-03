$(document).ready(function() {
    "use strict";


    var window_width = $(window).width(),
        window_height = window.innerHeight,
        header_height = $(".default-header").height(),
        header_height_static = $(".site-header.static").outerHeight(),
        fitscreen = window_height - header_height;

    $(".fullscreen").css("height", window_height)
    $(".fitscreen").css("height", fitscreen);


    // ------- Datepicker  js --------//
    if ($.fn.datepicker) {
        $(".date-picker").datepicker();
    }


    //------- Niceselect  js --------//
    if ($.fn.niceSelect) {
        if (document.getElementById("default-select")) {
            $('select').niceSelect();
        }
        if (document.getElementById("default-select2")) {
            $('select').niceSelect();
        }
        if (document.getElementById("service-select")) {
            $('select').niceSelect();
        }
    }

    //------- Lightbox  js --------//  

    if ($.fn.magnificPopup) {
        $('.img-gal').magnificPopup({
            type: 'image',
            gallery: {
                enabled: true
            }
        });

        $('.gallery-grid').magnificPopup({
            delegate: '.img-pop-up',
            type: 'image',
            closeBtnInside: false,
            mainClass: 'mfp-fade',
            removalDelay: 160,
            gallery: {
                enabled: true,
                navigateByImgClick: true,
                preload: [0, 1]
            },
            image: {
                titleSrc: function(item) {
                    return item.el.find('.caption-overlay h4').text() || item.el.find('img').attr('alt') || '';
                }
            }
        });

        $('.play-btn').magnificPopup({
            type: 'iframe',
            mainClass: 'mfp-fade',
            removalDelay: 160,
            preloader: false,
            fixedContentPos: false
        });
    }

    //------- Superfish nav menu  js --------//  

    if ($.fn.superfish) {
        $('.nav-menu').superfish({
            animation: {
                opacity: 'show'
            },
            speed: 400
        });
    }



    //------- Owl Carusel  js --------//  

    if ($.fn.owlCarousel) {
        $('.active-hot-deal-carusel').owlCarousel({
            items:1,
            loop:true,
            autoplay:true,
            autoplayHoverPause: true,
            smartSpeed:500,
            margin:30,
            dots: true
        });

        $('.active-testimonial').owlCarousel({
            items: 2,
            loop: true,
            margin: 30,
            autoplayHoverPause: true,
            smartSpeed:500,
            dots: true,
            autoplay: true,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 1,
                },
                992: {
                    items: 2,
                }
            }
        });

        $('.active-recent-blog-carusel').owlCarousel({
            items: 3,
            loop: true,
            margin: 30,
            dots: true,
            autoplayHoverPause: true,
            smartSpeed:500,
            autoplay: true,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 1,
                },
                768: {
                    items: 2,
                },
                961: {
                    items: 3,
                }
            }
        });
    }

    //------- Mobile Nav  js --------//  

    if ($('#nav-menu-container').length) {
        var $mobile_nav = $('#nav-menu-container').clone().prop({
            id: 'mobile-nav'
        });
        $mobile_nav.find('> ul').attr({
            'class': '',
            'id': ''
        });
        $('body .main-menu').append($mobile_nav);
        $('body .main-menu').prepend('<button type="button" id="mobile-nav-toggle"><i class="lnr lnr-menu"></i></button>');
        $('body .main-menu').append('<div id="mobile-body-overly"></div>');
        $('#mobile-nav').find('.menu-has-children').prepend('<i class="lnr lnr-chevron-down"></i>');

        $(document).on('click', '.menu-has-children i', function(e) {
            $(this).next().toggleClass('menu-item-active');
            $(this).nextAll('ul').eq(0).slideToggle();
            $(this).toggleClass("lnr-chevron-up lnr-chevron-down");
        });

        $(document).on('click', '#mobile-nav-toggle', function(e) {
            $('body').toggleClass('mobile-nav-active');
            $('#mobile-nav-toggle i').toggleClass('lnr-cross lnr-menu');
            $('#mobile-body-overly').toggle();
        });

            $(document).on('click', function(e) {
            var container = $("#mobile-nav, #mobile-nav-toggle");
            if (!container.is(e.target) && container.has(e.target).length === 0) {
                if ($('body').hasClass('mobile-nav-active')) {
                    $('body').removeClass('mobile-nav-active');
                    $('#mobile-nav-toggle i').toggleClass('lnr-cross lnr-menu');
                    $('#mobile-body-overly').fadeOut();
                }
            }
        });
    } else if ($("#mobile-nav, #mobile-nav-toggle").length) {
        $("#mobile-nav, #mobile-nav-toggle").hide();
    }

    //------- Smooth Scroll  js --------//  

    $('.nav-menu a, #mobile-nav a, .scrollto').on('click', function() {
        if (location.pathname.replace(/^\//, '') == this.pathname.replace(/^\//, '') && location.hostname == this.hostname) {
            var target = $(this.hash);
            if (target.length) {
                var top_space = 0;

                if ($('#header').length) {
                    top_space = $('#header').outerHeight();

                    if (!$('#header').hasClass('header-fixed')) {
                        top_space = top_space;
                    }
                }

                $('html, body').animate({
                    scrollTop: target.offset().top - top_space
                }, 1500, 'easeInOutExpo');

                if ($(this).parents('.nav-menu').length) {
                    $('.nav-menu .menu-active').removeClass('menu-active');
                    $(this).closest('li').addClass('menu-active');
                }

                if ($('body').hasClass('mobile-nav-active')) {
                    $('body').removeClass('mobile-nav-active');
                    $('#mobile-nav-toggle i').toggleClass('lnr-times lnr-bars');
                    $('#mobile-body-overly').fadeOut();
                }
                return false;
            }
        }
    });

    $(document).ready(function() {

        $('html, body').hide();

        if (window.location.hash) {

            setTimeout(function() {

                $('html, body').scrollTop(0).show();

                $('html, body').animate({

                    scrollTop: $(window.location.hash).offset().top - 108

                }, 1000)

            }, 0);

        } else {

            $('html, body').show();

        }

    });


    jQuery(document).ready(function($) {
        // Get current path and find target link
        var path = window.location.pathname.split("/").pop();

        // Account for home page with empty path
        if (path === '' || path === 'index.php') {
            path = 'index.php';
        }

        var target = $('nav a[href="' + path + '"]');
        // Add active class to target link
        target.addClass('menu-active');
    });

    $(document).ready(function() {
        if ($('.menu-has-children ul>li a').hasClass('menu-active')) {
            $('.menu-active').closest("ul").parentsUntil("a").addClass('parent-active');
        }
    });




    //------- Header Scroll Class  js --------//  

    $(window).scroll(function() {
        if ($(this).scrollTop() > 100) {
            $('#header').addClass('header-scrolled');
        } else {
            $('#header').removeClass('header-scrolled');
        }
    });

    //------- Google Map  js --------//  

    if (document.getElementById("map")) {
        google.maps.event.addDomListener(window, 'load', init);

        function init() {
            var mapOptions = {
                zoom: 11,
                center: new google.maps.LatLng(40.6700, -73.9400), // New York
                styles: [{
                    "featureType": "water",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#e9e9e9"
                    }, {
                        "lightness": 17
                    }]
                }, {
                    "featureType": "landscape",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#f5f5f5"
                    }, {
                        "lightness": 20
                    }]
                }, {
                    "featureType": "road.highway",
                    "elementType": "geometry.fill",
                    "stylers": [{
                        "color": "#ffffff"
                    }, {
                        "lightness": 17
                    }]
                }, {
                    "featureType": "road.highway",
                    "elementType": "geometry.stroke",
                    "stylers": [{
                        "color": "#ffffff"
                    }, {
                        "lightness": 29
                    }, {
                        "weight": 0.2
                    }]
                }, {
                    "featureType": "road.arterial",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#ffffff"
                    }, {
                        "lightness": 18
                    }]
                }, {
                    "featureType": "road.local",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#ffffff"
                    }, {
                        "lightness": 16
                    }]
                }, {
                    "featureType": "poi",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#f5f5f5"
                    }, {
                        "lightness": 21
                    }]
                }, {
                    "featureType": "poi.park",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#dedede"
                    }, {
                        "lightness": 21
                    }]
                }, {
                    "elementType": "labels.text.stroke",
                    "stylers": [{
                        "visibility": "on"
                    }, {
                        "color": "#ffffff"
                    }, {
                        "lightness": 16
                    }]
                }, {
                    "elementType": "labels.text.fill",
                    "stylers": [{
                        "saturation": 36
                    }, {
                        "color": "#333333"
                    }, {
                        "lightness": 40
                    }]
                }, {
                    "elementType": "labels.icon",
                    "stylers": [{
                        "visibility": "off"
                    }]
                }, {
                    "featureType": "transit",
                    "elementType": "geometry",
                    "stylers": [{
                        "color": "#f2f2f2"
                    }, {
                        "lightness": 19
                    }]
                }, {
                    "featureType": "administrative",
                    "elementType": "geometry.fill",
                    "stylers": [{
                        "color": "#fefefe"
                    }, {
                        "lightness": 20
                    }]
                }, {
                    "featureType": "administrative",
                    "elementType": "geometry.stroke",
                    "stylers": [{
                        "color": "#fefefe"
                    }, {
                        "lightness": 17
                    }, {
                        "weight": 1.2
                    }]
                }]
            };
            var mapElement = document.getElementById('map');
            var map = new google.maps.Map(mapElement, mapOptions);
            var marker = new google.maps.Marker({
                position: new google.maps.LatLng(40.6700, -73.9400),
                map: map,
                title: 'Snazzy!'
            });
        }
    }

    //------- Mailchimp js --------//  

    $(document).ready(function() {
        $('#mc_embed_signup').find('form').ajaxChimp();
    });

});

// ============================
// Custom scripts moved from PHP
// ============================
$(document).ready(function() {
    // New MGU navigation
    var $navToggle = $('.mgu-nav-toggle');
    var $navList = $('.mgu-nav-list');

    $navToggle.on('click', function(e) {
        e.preventDefault();
        var isOpen = $navList.hasClass('is-open');
        $navList.toggleClass('is-open', !isOpen);
        $navToggle.attr('aria-expanded', String(!isOpen));
    });

    $('.mgu-dropdown-toggle').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var $item = $(this).closest('.mgu-nav-item');
        var isOpen = $item.hasClass('open');
        $item.toggleClass('open', !isOpen);
        $(this).attr('aria-expanded', String(!isOpen));
    });

    $('.mgu-nav-item.has-dropdown').on('mouseenter', function() {
        if (window.matchMedia('(min-width: 992px)').matches) {
            var $item = $(this);
            clearTimeout($item.data('mgu-hover-close'));
            $item.siblings('.mgu-nav-item').removeClass('open')
                .find('.mgu-dropdown-toggle').attr('aria-expanded', 'false');
            $item.addClass('open')
                .children('.mgu-dropdown-toggle').attr('aria-expanded', 'true');
        }
    }).on('mouseleave', function() {
        if (window.matchMedia('(min-width: 992px)').matches) {
            var $item = $(this);
            var closeTimer = setTimeout(function() {
                $item.removeClass('open')
                    .children('.mgu-dropdown-toggle').attr('aria-expanded', 'false');
            }, 400);
            $item.data('mgu-hover-close', closeTimer);
        }
    });

    $('.mgu-submenu').on('mouseenter', function() {
        clearTimeout($(this).closest('.mgu-nav-item').data('mgu-hover-close'));
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.mgu-nav').length) {
            $navList.removeClass('is-open');
            $navToggle.attr('aria-expanded', 'false');
            $('.mgu-nav-item.open').removeClass('open');
            $('.mgu-dropdown-toggle').attr('aria-expanded', 'false');
        }
    });

    $(document).on('keydown', function(e) {
        if (e.key === 'Escape') {
        }
    });

    $('.mgu-submenu a').on('click', function() {
        if (window.innerWidth <= 991) {
            $navList.removeClass('is-open');
            $navToggle.attr('aria-expanded', 'false');
        }
    });

    // Dropdown menu click behavior (desktop)
    $('.nav-menu .menu-has-children > a').on('click', function(e) {
        var href = ($(this).attr('href') || '').trim();
        var isPlaceholder = href === '' || href === '#' || href.toLowerCase() === 'javascript:void(0)';

        if (!isPlaceholder) {
            return;
        }

        if ($(this).closest('.nav-menu').length && !$(this).closest('ul ul').length) {
            e.preventDefault();
            var $parent = $(this).parent();
            var wasOpen = $parent.hasClass('show-dropdown');

            $('.nav-menu .menu-has-children').removeClass('show-dropdown');
            $('.nav-menu .menu-has-children ul .menu-has-children').removeClass('show-dropdown');

            if (!wasOpen) {
                $parent.addClass('show-dropdown');
            }
        } else if ($(this).parent().hasClass('menu-has-children')) {
            e.preventDefault();
            e.stopPropagation();
            $(this).parent().toggleClass('show-dropdown');
        }
    });

    $(document).on('click', function(e) {
        if (!$(e.target).closest('.menu-has-children').length) {
            $('.nav-menu .menu-has-children').removeClass('show-dropdown');
            $('.nav-menu .menu-has-children ul .menu-has-children').removeClass('show-dropdown');
        }
    });

    $('.nav-menu .menu-has-children ul').on('click', function(e) {
        e.stopPropagation();
    });

    $('#nav-menu-container .nav-menu ul li a').on('click', function(e) {
        e.stopPropagation();
    });

    // Mobile nav submenu toggle
    $(document).on('click', '#mobile-nav .menu-has-children > a', function(e) {
        var href = ($(this).attr('href') || '').trim();
        var isPlaceholder = href === '' || href === '#' || href.toLowerCase() === 'javascript:void(0)';
        if (isPlaceholder) {
            e.preventDefault();
            $(this).siblings('i').trigger('click');
        }
    });

    // Systems carousel (home page)
    if ($.fn.owlCarousel && $('.systems-carousel').length) {
        var systemsCarousel = $('.systems-carousel').owlCarousel({
            loop: true,
            center: true,
            margin: 30,
            autoplay: true,
            autoplayTimeout: 3000,
            smartSpeed: 180,
            autoplayHoverPause: true,
            nav: false,
            dots: false,
            responsive: {
                0: { items: 1, center: false },
                768: { items: 2, center: false },
                992: { items: 3 }
            }
        });

        $('#systems-next').on('click', function() {
            systemsCarousel.trigger('next.owl.carousel');
        });
        $('#systems-prev').on('click', function() {
            systemsCarousel.trigger('prev.owl.carousel');
        });
    }

    // Stats counter (home page)
    (function initCounters() {
        var counters = document.querySelectorAll('.counter');
        var statsSection = document.getElementById('stats-area');
        if (!counters.length || !statsSection) {
            return;
        }

        var speed = 200;
        var animateCounters = function() {
            counters.forEach(function(counter) {
                var updateCount = function() {
                    var target = Number(counter.getAttribute('data-target')) || 0;
                    var count = Number(counter.innerText.replace(/,/g, '')) || 0;
                    var inc = target / speed;

                    if (count < target) {
                        counter.innerText = Math.ceil(count + inc);
                        setTimeout(updateCount, 1);
                    } else {
                        counter.innerText = target.toLocaleString();
                    }
                };
                updateCount();
            });
        };

        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function(entries) {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        animateCounters();
                        observer.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.5 });
            observer.observe(statsSection);
        } else {
            animateCounters();
        }
    })();

    // Membership form datepickers
    if ($.fn.datepicker) {
        $('#dob').datepicker({
            changeMonth: true,
            changeYear: true,
            dateFormat: "dd-mm-yy",
            yearRange: "1950:2030"
        });

        $('#apply_date').datepicker({
            changeMonth: true,
            changeYear: true,
            dateFormat: "dd-mm-yy",
            yearRange: "1950:2030"
        });
    }

    // Downloads page search
    var $documentSearch = $('#documentSearch');
    if ($documentSearch.length) {
        $documentSearch.on('keyup', function() {
            var searchTerm = $(this).val().toLowerCase();
            var foundCount = 0;

            $('.document-category').show();
            $('.document-item').each(function() {
                var documentName = $(this).data('keywords');
                if (documentName.includes(searchTerm)) {
                    $(this).show();
                    $(this).closest('.collapse').collapse('show');
                    foundCount++;
                } else {
                    $(this).hide();
                }
            });

            $('.document-category').each(function(index) {
                var $items = $(this).find('.document-item');
                var visibleItems = $items.filter(':visible').length;
                var $collapse = $(this).find('.collapse');
                var $countBadge = $(this).find('.count-badge');

                if (visibleItems > 0) {
                    $(this).show();
                    $countBadge.text(visibleItems);
                } else {
                    $countBadge.text($items.length);
                    if (searchTerm.length > 0) {
                        $(this).hide();
                    } else {
                        $(this).show();
                        if (index === 0) {
                            $collapse.collapse('show');
                        } else {
                            $collapse.collapse('hide');
                        }
                    }
                }
            });

            if (foundCount === 0 && searchTerm.length > 0) {
                $('#noResults').show();
            } else {
                $('#noResults').hide();
            }

            if (searchTerm.length === 0) {
                $('.document-item').show();
                $('#documentAccordion .collapse').each(function(index) {
                    $(this).collapse(index === 0 ? 'show' : 'hide');
                });
            }
        });

        $('#documentAccordion .collapse:first').collapse('show');
    }

    // Calendar page interactivity
    (function initCalendarPage() {
        var dataEl = document.getElementById('calendar-data');
        if (!dataEl) {
            return;
        }

        var calendarData = null;
        try {
            calendarData = JSON.parse(dataEl.textContent || dataEl.innerText);
        } catch (err) {
            return;
        }

        var calendarDays = document.querySelectorAll('.calendar-day:not(.empty)');
        var eventsTitle = document.getElementById('events-title');
        var eventsContent = document.getElementById('events-content');
        var searchInput = document.getElementById('event-search-input');

        if (!eventsTitle || !eventsContent || !searchInput) {
            return;
        }

        var allEvents = calendarData.allEvents || [];
        var eventsByDate = calendarData.eventsByDate || {};
        var searchResults = calendarData.searchResults || [];
        var month = Number(calendarData.month);
        var year = Number(calendarData.year);
        var todayDay = calendarData.todayDay ? String(Number(calendarData.todayDay)) : '';
        var todayMonth = Number(calendarData.todayMonth);
        var todayYear = Number(calendarData.todayYear);
        var searchTermFromServer = calendarData.searchTerm || '';

        function formatTime(value) {
            if (!value || value === '00:00:00') {
                return 'N/A';
            }
            var parts = value.split(':');
            if (parts.length < 2) {
                return value;
            }
            var hours = parseInt(parts[0], 10);
            var minutes = parts[1];
            if (Number.isNaN(hours)) {
                return value;
            }
            var ampm = hours >= 12 ? 'PM' : 'AM';
            var hour12 = hours % 12 || 12;
            return hour12 + ':' + minutes + ' ' + ampm;
        }

        function formatDate(value) {
            if (!value) {
                return 'N/A';
            }
            var parts = value.split('-');
            if (parts.length !== 3) {
                return value;
            }
            var yearPart = Number(parts[0]);
            var monthPart = Number(parts[1]) - 1;
            var dayPart = Number(parts[2]);
            var dateObj = new Date(yearPart, monthPart, dayPart);
            return dateObj.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
        }

        function escapeHtml(value) {
            return String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function renderEvents(eventArray) {
            eventsContent.classList.add('is-loading');
            eventsContent.innerHTML = '';
            if (eventArray && eventArray.length > 0) {
                eventArray.forEach(function(event) {
                    var eventTitle = escapeHtml(event.title || 'Library Event');
                    var eventLocation = escapeHtml(event.location || 'N/A');
                    var eventDescription = escapeHtml(event.description || 'No description available.');
                    var eventImage = event.image ? '<img src="' + escapeHtml(event.image) + '" alt="' + eventTitle + '" class="event-item-image">' : '';
                    var eventTime = formatTime(event.event_time);
                    var eventDate = formatDate(event.event_date);
                    var detailsLink = event.id ? '<a class="event-details-link" href="event_detail.php?id=' + encodeURIComponent(event.id) + '">View Details</a>' : '';

                    var eventCard = ''
                            + '<div class="event-item-card">'
                            + eventImage
                            + '<div class="event-item-content">'
                            + '<h4 class="event-title">' + eventTitle + '</h4>'

                            + '<div class="event-meta">'
                            + eventDate + ' • ' + eventTime + ' • ' + eventLocation
                            + '</div>'

                            + '<p class="event-description-preview">'
                            + eventDescription
                            + '</p>'

                            + detailsLink
                            + '</div>'
                            + '</div>';
                    eventsContent.innerHTML += eventCard;
                });
            } else {
                eventsContent.innerHTML = '<div class="events-empty">No events found for this date.</div>';
            }
            eventsContent.classList.remove('is-loading');
        }

        function showAllEvents() {
            eventsTitle.textContent = 'All Library Events';
            calendarDays.forEach(function(d) { d.classList.remove('selected'); });
            renderEvents(allEvents);
        }

        function showEventsForDay(day) {
            var dayKey = String(Number(day));
            var date = new Date(year, month - 1, dayKey);
            var options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            eventsTitle.textContent = 'Events on ' + date.toLocaleDateString('en-US', options);

            renderEvents(eventsByDate[dayKey]);

            calendarDays.forEach(function(d) { d.classList.remove('selected'); });
            var dayEl = document.querySelector(".calendar-day[data-day='" + dayKey + "']");
            if (dayEl) {
                dayEl.classList.add('selected');
            }
        }

        searchInput.addEventListener('input', function() {
            var searchTerm = this.value.toLowerCase().trim();
            if (searchTerm.length > 2) {
                eventsTitle.textContent = 'Search Results for "' + searchTerm + '"';
                var filteredEvents = allEvents.filter(function(event) {
                    var title = (event.title || '').toLowerCase();
                    var description = (event.description || '').toLowerCase();
                    return title.includes(searchTerm) || description.includes(searchTerm);
                });
                renderEvents(filteredEvents);
            } else if (searchTerm.length === 0) {
                showAllEvents();
            }
        });

        calendarDays.forEach(function(dayElement) {
            dayElement.addEventListener('click', function() {
                searchInput.value = '';
                var day = this.getAttribute('data-day');
                showEventsForDay(day);
            });
        });

        if (searchResults.length > 0) {
            eventsTitle.textContent = 'Search Results for "' + searchTermFromServer + '"';
            renderEvents(searchResults);
        } else {
            showAllEvents();
        }
    })();

    // Phone input helper (if intl-tel-input is loaded)
    var phoneInputField = document.querySelector('#phone');
    if (phoneInputField && window.intlTelInput) {
        window.intlTelInput(phoneInputField, {
            initialCountry: "in",
            preferredCountries: ["in", "us", "gb"],
            separateDialCode: true,
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.19/js/utils.js"
        });

        phoneInputField.addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '');
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
    }

});

// Accessibility controls. Settings are saved locally for the visitor's next page.
var accessibilityFontSize = 100;
var accessibilityStorageAvailable = false;
var accessibilitySettings = {};
var accessibilityClasses = {
    contrast: 'high-contrast', links: 'accessibility-highlight-links', spacing: 'accessibility-text-spacing',
    animations: 'accessibility-pause-animations', images: 'accessibility-hide-images', dyslexia: 'dyslexia',
    cursor: 'accessibility-big-cursor', tooltips: 'accessibility-tooltips', lineHeight: 'accessibility-line-height',
    align: 'accessibility-align-text', saturation: 'accessibility-low-saturation'
};

function accessibilitySave() {
    if (accessibilityStorageAvailable) {
        window.localStorage.setItem('mguAccessibilitySettings', JSON.stringify(accessibilitySettings));
        window.localStorage.setItem('accessibilityFontSize', String(accessibilityFontSize));
    }
}

function accessibilitySetStatus(message) {
    var status = document.getElementById('accessibility-status');
    if (status) status.textContent = message;
}

function accessibilitySyncUI() {
    document.querySelectorAll('[data-accessibility-action]').forEach(function(button) {
        var action = button.getAttribute('data-accessibility-action');
        var key = action === 'line-height' ? 'lineHeight' : action === 'font-size' ? 'fontSize' : action;
        button.classList.toggle('is-active', !!accessibilitySettings[key]);
        button.setAttribute('aria-pressed', accessibilitySettings[key] ? 'true' : 'false');
    });
    var position = accessibilitySettings.position || 'left';
    document.querySelectorAll('input[name="accessibility-position"]').forEach(function(input) { input.checked = input.value === position; });
}

function accessibilityApplySettings() {
    Object.keys(accessibilityClasses).forEach(function(key) {
        document.body.classList.toggle(accessibilityClasses[key], !!accessibilitySettings[key]);
    });
    document.documentElement.style.fontSize = accessibilityFontSize + '%';
    var container = document.getElementById('accessibility-container');
    if (container) {
        container.classList.remove('accessibility-position-left', 'accessibility-position-right', 'accessibility-position-hide');
        container.classList.add('accessibility-position-' + (accessibilitySettings.position || 'left'));
    }
    accessibilityUpdateTooltips(!!accessibilitySettings.tooltips);
    accessibilityControlMedia(!!accessibilitySettings.animations);
    accessibilitySyncUI();
}

function accessibilityUpdateTooltips(enabled) {
    document.querySelectorAll('a, button, input, select, textarea, img').forEach(function(element) {
        if (element.closest('#accessibility-container')) return;
        if (enabled) {
            var label = element.getAttribute('title') || element.getAttribute('aria-label') || element.getAttribute('alt') || '';
            if (label) element.setAttribute('data-accessibility-tooltip', label);
        } else {
            element.removeAttribute('data-accessibility-tooltip');
        }
    });
}

function accessibilityControlMedia(shouldPause) {
    if (!shouldPause) return;
    document.querySelectorAll('video, audio').forEach(function(media) {
        if (!media.paused) {
            media.setAttribute('data-accessibility-was-playing', 'true');
            media.pause();
        }
    });
}

function applyAccessibilitySettings() {
    try {
        var storedSize = window.localStorage.getItem('accessibilityFontSize');
        var storedSettings = window.localStorage.getItem('mguAccessibilitySettings');
        accessibilityStorageAvailable = true;
        accessibilitySettings = storedSettings ? JSON.parse(storedSettings) : {};
        if (accessibilitySettings.position === 'right') {
            accessibilitySettings.position = 'left';
        }
        if (storedSize) {
            var parsedSize = parseInt(storedSize, 10);
            if (!Number.isNaN(parsedSize)) {
                accessibilityFontSize = parsedSize;
            }
        }
        accessibilityApplySettings();
    } catch (err) {
        accessibilityStorageAvailable = false;
        document.documentElement.style.fontSize = accessibilityFontSize + "%";
    }
}

document.addEventListener('DOMContentLoaded', function() {
    applyAccessibilitySettings();
    var container = document.getElementById('accessibility-container');
    var toggle = document.getElementById('accessibility-toggle');
    var menu = document.getElementById('accessibility-menu');
    var close = document.querySelector('.accessibility-close');
    var lastFocus;
    function setMenu(open) {
        if (!menu || !toggle) return;
        menu.classList.toggle('is-open', open);
        menu.setAttribute('aria-hidden', open ? 'false' : 'true');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { lastFocus = document.activeElement; menu.focus(); } else if (lastFocus) { lastFocus.focus(); }
    }
    if (toggle && menu) {
        toggle.addEventListener('click', function() { setMenu(!menu.classList.contains('is-open')); });
        if (close) close.addEventListener('click', function() { setMenu(false); });
        document.addEventListener('click', function(event) { if (menu.classList.contains('is-open') && container && !container.contains(event.target)) setMenu(false); });
        document.addEventListener('keydown', function(event) {
            if (event.ctrlKey && event.key.toLowerCase() === 'u') {
                event.preventDefault();
                // Ctrl+U always restores a widget that was intentionally hidden.
                if (accessibilitySettings.position === 'hide') { accessibilitySettings.position = 'right'; accessibilityApplySettings(); accessibilitySave(); }
                setMenu(!menu.classList.contains('is-open'));
            }
            if (event.key === 'Escape' && menu.classList.contains('is-open')) setMenu(false);
        });
        menu.addEventListener('click', function(event) {
            var button = event.target.closest('[data-accessibility-action]');
            if (!button) return;
            var action = button.getAttribute('data-accessibility-action');
            if (action === 'reset') return resetAccessibility();
            if (action === 'read') return readPage();
            if (action === 'font-size') return increaseFont();
            var key = action === 'line-height' ? 'lineHeight' : action;
            accessibilitySettings[key] = !accessibilitySettings[key];
            accessibilityApplySettings(); accessibilitySave();
            var message = button.textContent.trim() + (accessibilitySettings[key] ? ' enabled.' : ' disabled.');
            if (action === 'animations' && accessibilitySettings[key]) message += ' Animated media has also been paused.';
            accessibilitySetStatus(message);
        });
        document.querySelectorAll('input[name="accessibility-position"]').forEach(function(input) {
            input.addEventListener('change', function() { accessibilitySettings.position = input.value; accessibilityApplySettings(); accessibilitySave(); if (input.value === 'hide') accessibilitySetStatus('Widget hidden. Reload this page to show it again.'); });
        });
    }
});

function increaseFont() {
    accessibilityFontSize = accessibilityFontSize >= 140 ? 100 : accessibilityFontSize + 10;
    accessibilitySettings.fontSize = accessibilityFontSize !== 100;
    accessibilityApplySettings(); accessibilitySave();
    accessibilitySetStatus('Text size set to ' + accessibilityFontSize + '%.');
}

function readPage() {
    var synth = window.speechSynthesis;
    if (synth.speaking) {
        synth.cancel();
    } else {
        var text = document.body.innerText;
        var utterance = new SpeechSynthesisUtterance(text);
        utterance.rate = 1;
        synth.speak(utterance); accessibilitySetStatus('Reading this page aloud. Select this option again to stop.');
    }
}

function resetAccessibility() {
    if (window.speechSynthesis) window.speechSynthesis.cancel();
    accessibilityFontSize = 100; accessibilitySettings = { position: 'left' };
    accessibilityApplySettings(); accessibilitySave();
    accessibilitySetStatus('All accessibility settings have been reset.');
}

// Backwards-compatible helpers for any older page markup.
function toggleContrast() { accessibilitySettings.contrast = !accessibilitySettings.contrast; accessibilityApplySettings(); accessibilitySave(); }
function toggleDyslexiaFont() { accessibilitySettings.dyslexia = !accessibilitySettings.dyslexia; accessibilityApplySettings(); accessibilitySave(); }
function resetFont() { accessibilityFontSize = 100; accessibilityApplySettings(); accessibilitySave(); }

// Membership form helpers
function toggleMembershipForm() {
    var type = document.getElementById("membershipType");
    var tempForm = document.getElementById("temporaryForm");
    var permForm = document.getElementById("permanentForm");

    if (!type || !tempForm || !permForm) {
        return;
    }

    function setSectionEnabled(section, enabled) {
        var fields = section.querySelectorAll('input, select, textarea');
        fields.forEach(function(field) {
            field.disabled = !enabled;
        });
    }

    if (type.value === "Temporary") {
        tempForm.style.display = "block";
        permForm.style.display = "none";
        setSectionEnabled(tempForm, true);
        setSectionEnabled(permForm, false);
    } else if (type.value === "Permanent") {
        tempForm.style.display = "none";
        permForm.style.display = "block";
        setSectionEnabled(tempForm, false);
        setSectionEnabled(permForm, true);
    } else {
        tempForm.style.display = "none";
        permForm.style.display = "none";
        setSectionEnabled(tempForm, false);
        setSectionEnabled(permForm, false);
    }
}

function closePopup() {
    window.location.href = "membership_form.php";
}

function closeSuccess() {
    var successBox = document.getElementById("successBox");
    if (successBox) {
        successBox.style.display = "none";
    }
}

function toggleOtherDepartment() {
    var dept = document.getElementById("department");
    var otherBox = document.getElementById("otherDepartmentBox");
    var otherInput = otherBox ? otherBox.querySelector('input') : null;
    if (!dept || !otherBox) {
        return;
    }
    if (dept.value === "Others") {
        otherBox.style.display = "block";
        if (otherInput) {
            otherInput.disabled = false;
        }
    } else {
        otherBox.style.display = "none";
        if (otherInput) {
            otherInput.disabled = true;
            otherInput.value = "";
        }
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleMembershipForm();
    toggleOtherDepartment();
});
