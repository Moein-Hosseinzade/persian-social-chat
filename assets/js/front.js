/* global WPSCB_FRONT */
(function() {
    function wpscb_init() {
        if ( typeof WPSCB_FRONT === 'undefined' ) {
            return;
        }
        let wpscb_contacts = WPSCB_FRONT.contacts || [];
        const wpscb_settings = WPSCB_FRONT.settings || {};
        const wpscb_advanced = WPSCB_FRONT.advanced || {};
        const wpscb_i18n = WPSCB_FRONT.i18n || {};

        if ( wpscb_settings.enabled === 0 || wpscb_settings.enabled === '0' || wpscb_settings.enabled === false ) {
            return;
        }

        if ( ! wpscb_contacts || ! wpscb_contacts.length ) {
            return;
        }

        let wpscb_root = document.getElementById('wpscb-widget-root');
        if ( ! wpscb_root ) {
            wpscb_root = document.createElement('div');
            wpscb_root.id = 'wpscb-widget-root';
            wpscb_root.className = ( wpscb_settings.position === 'left' ) ? 'wpscb-left' : 'wpscb-right';
            if ( document.body ) {
                document.body.appendChild( wpscb_root );
            } else {
                document.documentElement.appendChild( wpscb_root );
            }
        }

        let wpscb_isOpen = false;

    function wpscb_getWordPressTime() {
        const timezone = WPSCB_FRONT.timezone || {};
        const o = parseFloat(timezone.offset);
        const offsetHours = Number.isFinite(o) ? o : 3.5;
        const now = new Date();
        const utc = now.getTime() + (now.getTimezoneOffset() * 60000);
        const wpTime = new Date(utc + (offsetHours * 3600000));
        return wpTime;
    }

    function wpscb_timeToMinutes( value ) {
        if ( ! /^\d{2}:\d{2}$/.test( value || '' ) ) {
            return null;
        }
        const parts = value.split( ':' ).map( Number );
        if ( parts[0] > 23 || parts[1] > 59 ) {
            return null;
        }
        return ( parts[0] * 60 ) + parts[1];
    }

    function wpscb_isContactAvailable( availability ) {
        if ( ! availability || 'object' !== typeof availability ) {
            return true;
        }
        if ( Object.keys(availability).length === 0 ) {
            return true;
        }

        const wpNow = wpscb_getWordPressTime();
        const dayNames = ['sun','mon','tue','wed','thu','fri','sat'];
        const currentDay = dayNames[wpNow.getDay()];
        const currentHour = wpNow.getHours();
        const currentMinute = wpNow.getMinutes();
        const currentMinutes = currentHour * 60 + currentMinute;

        if ( Array.isArray(availability.days) && availability.hours ) {
            const startTime = availability.hours.start || '00:00';
            const endTime = availability.hours.end || '23:59';
            const start = wpscb_timeToMinutes( startTime );
            const end = wpscb_timeToMinutes( endTime );
            const previousDay = dayNames[(wpNow.getDay() + 6) % dayNames.length];

            if(start === null || end === null || start === end) {
                return false;
            }

            if(start < end) {
                return availability.days.includes(currentDay) && currentMinutes >= start && currentMinutes <= end;
            }

            return (availability.days.includes(currentDay) && currentMinutes >= start)
                || (availability.days.includes(previousDay) && currentMinutes <= end);
        }

        const slots = Array.isArray(availability[currentDay]) ? availability[currentDay] : [];
        const previousDay = dayNames[(wpNow.getDay() + 6) % dayNames.length];
        const previousDaySlots = Array.isArray(availability[previousDay]) ? availability[previousDay] : [];

        for(let i = 0; i < slots.length; i++){
            const slot = slots[i];
            const start = slot && wpscb_timeToMinutes(slot.start);
            const end = slot && wpscb_timeToMinutes(slot.end);
            if(start === null || end === null || start === end) continue;

            if(start < end){
                if(currentMinutes >= start && currentMinutes <= end){
                    return true;
                }
            } else {
                if(currentMinutes >= start){
                    return true;
                }
            }
        }

        for(let i = 0; i < previousDaySlots.length; i++){
            const slot = previousDaySlots[i];
            const start = slot && wpscb_timeToMinutes(slot.start);
            const end = slot && wpscb_timeToMinutes(slot.end);
            if(start === null || end === null || start === end) continue;

            if(start > end && currentMinutes <= end){
                return true;
            }
        }

        const hasAnyConfiguredSlot = Object.keys(availability).some(function(day){
            return Array.isArray(availability[day]) && availability[day].length > 0;
        });

        if(!hasAnyConfiguredSlot){
            return true;
        }

        return false;
    }

    function wpscb_getNetworkIcon(network) {
        const svg = {
            phone: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#10B981"/><path fill="#fff" d="M6.6 10.8c1.4 2.8 3.7 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1-9.4 0-17-7.6-17-17 0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.6.1.3 0 .7-.2 1L6.6 10.8z"/></svg>',
            sms: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#3B82F6"/><path fill="#fff" d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
            whatsapp: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#25D366"/><path fill="#fff" d="M12.04 4.5A7.5 7.5 0 0 0 5.5 15.77l-.96 3.52 3.6-.94A7.5 7.5 0 1 0 12.04 4.5zm0 13.68c-1.22 0-2.42-.33-3.46-.95l-.25-.15-2.57.67.69-2.5-.16-.26a6.18 6.18 0 1 1 5.75 3.19zm3.38-4.63c-.19-.09-1.1-.54-1.27-.6-.17-.06-.3-.09-.43.1-.12.18-.48.6-.59.72-.11.12-.22.14-.4.05-.19-.09-.79-.29-1.5-.93-.56-.5-.94-1.11-1.05-1.3-.11-.19-.01-.29.08-.38.08-.08.19-.22.28-.33.09-.11.12-.19.18-.31.06-.12.03-.23-.01-.32-.05-.09-.43-1.04-.59-1.42-.16-.37-.32-.32-.44-.33h-.37c-.13 0-.34.05-.51.24s-.68.66-.68 1.62.7 1.88.79 2.01c.1.13 1.37 2.09 3.32 2.93.46.2.83.32 1.11.41.47.15.89.13 1.23.08.38-.06 1.1-.45 1.25-.88.16-.44.16-.81.11-.88-.05-.08-.18-.12-.37-.21z"/></svg>',
            telegram: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#229ED9"/><path fill="#fff" d="M18.8 6.2 4.3 11.8c-.8.3-.8 1.4.1 1.6l3.7 1.1 1.4 4.3c.2.7 1.2.8.7-.1l1.9-3.2 4.1 3c.6.5 1.4.1 1.6-.7l2.5-11.7c.2-.8-.8-1.4-1.5-.9z"/></svg>',
            eitaa: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#E37600"/><path d="M6.1 21.5c-.8-.3-1.5-1-1.9-1.8-.2-.7-.2-1.5-.1-6.8.1-5.7.1-5.4.3-6.3.1-.5.5-1.3.8-1.7 1-1.5 2.5-2.4 4.3-2.8.4-.1.9-.1 5.7-.1 5.9 0 5.7 0 6.7.3 1.7.5 3.1 1.5 4.1 2.9.3.9.3 1 .3 3.4v2.1l-.4.3c-.5.4-1.2 1-2.2 2-1.1 1.2-2.3 2.3-2.8 2.7-1.2 1-2.4 1.6-3.5 1.8-.6.1-1.6.1-2.2-.1-.5-.1-.5-.2-.7.4-.2.5-.3 1-.3 1.5v.4l-.1 0c-1.1-.2-2.3-1.2-2.7-2.4-.1-.5-.2-.9-.2-1.2v-.3l-.3-.3c-.6-.6-1-1.2-1.1-2-.2-1.1.3-2.4 1.4-3.5 1.2-1.2 3-2.2 4.7-2.5.6-.1 1.7-.2 2.3-.1 1.1.2 2 .7 2.5 1.5.2.3.2.3.2.5 0 .2-.1.4-.2.5-.4.6-1.7 1.3-3.2 1.6-2.5.6-4.1-.1-3.8-1.7 0-.2.1-.3.1-.3 0 0-.3.1-.5.3-.5.3-.9.9-1 1.5-.1.1-.1.4 0 .6 0 .3.1.4.2.7.1.2.3.4.4.5l.2.2-.1.1c-.2.3-.6.8-.6 1.1-.2.5-.2.8-.1 1.7.1.4.4 1 .7 1.4.2.3.8.7.8.7 0 0 .1-.1.1-.1 0-.2.2-.9.3-1.3.4-1 1.3-1.9 2.7-2.6.2-.1.9-.4 1.5-.7 1.3-.6 2-.9 2.4-1.2 1.1-.8 1.8-2 2-3.4.1-.5.1-1.5 0-2.1-.3-2.3-2.1-3.9-4.6-4.1-2.8-.3-6.3 1.8-8.5 5.1-1.1 1.6-1.8 3.4-2.1 5.1-.1.7-.2 2 0 2.6.2 1.6.8 2.9 1.8 3.9.6.7 1.2 1.1 1.8 1.2 2.3 1.1 4.8 1.1 7 .1.9-.4 1.9-1.1 2.9-2.1.9-1 1.6-1.8 3.4-4.2.9-1.3 1.8-2.2 2.1-2.5l.1-.1v2.9c0 2.8 0 2.9-.1 3.4-.6 2.5-2.4 4.4-4.9 4.9l-.4.1h-5.5c-4.5.1-5.6 0-5.9-.1z" fill="#FFF"/></svg>',
            bale: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#18C477"/><path fill="#fff" d="M12 4C7.58 4 4 7.58 4 12c0 1.62.48 3.13 1.3 4.4L4.2 20.2c-.15.45.25.85.7.7l3.8-1.1C10.03 20.42 10.98 20.7 12 20.7c4.42 0 8-3.58 8-8s-3.58-8-8-8zm-1.8 11.5c-1.3 0-2.3-1-2.3-2.3s1-2.3 2.3-2.3 2.3 1 2.3 2.3-1 2.3-2.3 2.3zm4.5-4c-.7 0-1.3-.6-1.3-1.3s.6-1.3 1.3-1.3 1.3.6 1.3 1.3-.6 1.3-1.3 1.3z"/></svg>',
            rubika: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#5E2590"/><path fill="#FFC107" d="M12 4c-2 0-3.6 1.6-3.6 3.6 0 1.2.6 2.3 1.6 2.9L12 12l2-1.5c1-.6 1.6-1.7 1.6-2.9C15.6 5.6 14 4 12 4z"/><path fill="#E91E63" d="M20 12c0-2-1.6-3.6-3.6-3.6-1.2 0-2.3.6-2.9 1.6L12 12l1.5 2c.6 1 1.7 1.6 2.9 1.6 2 0 3.6-1.6 3.6-3.6z"/><path fill="#00BCD4" d="M12 20c2 0 3.6-1.6 3.6-3.6 0-1.2-.6-2.3-1.6-2.9L12 12l-2 1.5c-1 .6-1.6 1.7-1.6 2.9 0 2 1.6 3.6 3.6 3.6z"/><path fill="#4CAF50" d="M4 12c0 2 1.6 3.6 3.6 3.6 1.2 0 2.3-.6 2.9-1.6L12 12l-1.5-2C9.9 9 8.8 8.4 7.6 8.4 5.6 8.4 4 10 4 12z"/></svg>',
            soroush: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#0099CC"/><path d="M5.97 23.94c-.41-.07-.82-.23-1.33-.46-.9-.52-1.58-1.45-1.8-2.47-.09-.4-.1-.9-.08-4.02.02-3.33.01-3.22.16-3.77.08-.27.3-.75.46-.99.5-.75 1.12-1.33 1.8-1.68.22-.1.52-.15 3.38-.15 3.49 0 3.37 0 3.94.18 1.05.24 1.97.82 2.41 1.67.18.52.19.6.21 1.98l.01 1.24-.22.15c-.31.21-.72.59-1.29 1.2-.66.7-1.32 1.35-1.66 1.62-.73.59-1.4.92-2.08 1.04-.35.06-.94.04-1.28-.05-.31-.08-.29-.09-.41.26-.11.23-.18.49-.18.86l-.02.23-.08-.02c-.68-.13-1.35-.72-1.61-1.39-.06-.18-.14-.41-.14-.68l-.01-.19-.17-.16c-.36-.33-.59-.73-.67-1.15-.12-.67.19-1.42.86-2.1.71-.72 1.75-1.28 2.77-1.5.37-.08 1.02-.1 1.34-.04.64.11 1.15.43 1.48.91.1.15.11.17.1.31 0 .11-.05.21-.1.28-.26.36-1.03.75-1.86.94-1.47.33-2.4-.08-2.25-.98.01-.09.02-.17.02-.17-.02-.02-.16.06-.32.17-.27.19-.5.55-.59.9-.02.09-.03.23-.02.36.01.18.03.25.11.41.05.1.15.25.23.33l.13.14-.05.07c-.09.13-.21.34-.38.68-.11.28-.11.46-.06 1.01.06.26.23.61.41.82.13.16.44.43.49.43.01 0 .02-.03.02-.06 0-.13.1-.54.18-.74.24-.59.75-1.09 1.57-1.53.14-.07.53-.26.88-.42.76-.35 1.17-.57 1.4-.73.66-.46 1.06-1.15 1.19-2.02.05-.32.05-.91 0-1.23-.21-1.36-1.22-2.29-2.69-2.44-1.63-.17-3.71 1.09-4.99 2.86-.62.94-1.04 1.99-1.22 3.04-.07.41-.09 1.16-.05 1.53.11.95.46 1.72 1.06 2.32.23.22.48.4.64.52 1.32.63 2.78.64 4.07.04.56-.26 1.1-.67 1.69-1.26.57-.57.95-1.05 2.01-2.49.58-.79 1.04-1.32 1.27-1.45l.08-.05-.01 1.72c-.01 1.67-.01 1.73-.07 1.99-.33 1.49-1.42 2.59-2.9 2.93l-.26.06-3.22.01c-2.64 0-3.26-.01-3.46-.03z" fill="#FFF"/></svg>',
            gap: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#6B3FA0"/><path fill="#fff" d="M12 4C7.58 4 4 7.58 4 12c0 4.42 3.58 8 8 8 1.4 0 2.7-.36 3.84-1l3.46 1c.42.12.82-.28.7-.7l-1-3.46C19.64 14.7 20 13.4 20 12c0-4.42-3.58-8-8-8zm1.5 12h-3c-1.93 0-3.5-1.57-3.5-3.5S8.57 9 10.5 9h3c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5h-3c-.28 0-.5.22-.5.5s.22.5.5.5h3c1.93 0 3.5 1.57 3.5 3.5s-1.57 3.5-3.5 3.5z"/></svg>',
            igap: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><rect width="24" height="24" rx="5" fill="#0288D1"/><path fill="#fff" d="M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm-1 4h2v2h-2V8zm0 4h2v5h-2v-5z"/></svg>'
        };
        return svg[network] || '<svg viewBox="0 0 24 24" width="20" height="20"><rect width="24" height="24" rx="5" fill="#64748b"/><path fill="#fff" d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>';
    }

    function wpscb_normalizePhone(val, withPlus) {
        let digits = (val || '').replace(/[^0-9+]/g, '');
        const iranMatch = digits.match(/^(?:\+98|0098|98|0)?(9\d{9})$/);
        if (iranMatch) {
            return withPlus ? ('+98' + iranMatch[1]) : ('98' + iranMatch[1]);
        }
        if (withPlus && !digits.startsWith('+') && digits.length >= 8) {
            return '+' + digits;
        }
        return digits;
    }

    function wpscb_isPhone(val) {
        const clean = (val || '').trim();
        const digits = clean.replace(/[^0-9+]/g, '');
        return /^(\+98|0098|98|0)?9\d{9}$/.test(digits) || (/^\+?[0-9]{8,15}$/.test(digits) && !/^[a-zA-Z]/.test(clean));
    }

    function wpscb_buildURL(network, value, message){
        const msg = message ? encodeURIComponent(message) : '';
        const v = (value || '').trim();
        const vClean = v.replace(/^@/, '');
        const isPhone = wpscb_isPhone(v);

        const urlMap = {
            phone: (v) => 'tel:' + v.replace(/[^0-9+]/g, ''),
            sms: (v, m) => 'sms:' + v.replace(/[^0-9+]/g, '') + (m ? '?body=' + m : ''),
            whatsapp: (v, m) => 'https://wa.me/' + wpscb_normalizePhone(v, false) + (m ? '?text=' + m : ''),
            telegram: (v) => /^https?:\/\//i.test(v) ? v : (isPhone ? ('https://t.me/' + wpscb_normalizePhone(v, true)) : ('https://t.me/' + encodeURIComponent(vClean))),
            eitaa: (v) => /^https?:\/\//i.test(v) ? v : (vClean.startsWith('joinchat/') ? ('https://eitaa.com/' + vClean) : ('https://eitaa.com/' + encodeURIComponent(vClean))),
            bale: (v) => /^https?:\/\//i.test(v) ? v : ('https://ble.ir/' + encodeURIComponent(vClean)),
            rubika: (v) => /^https?:\/\//i.test(v) ? v : (vClean.startsWith('joinc/') ? ('https://rubika.ir/' + vClean) : ('https://rubika.ir/' + encodeURIComponent(vClean))),
            soroush: (v) => /^https?:\/\//i.test(v) ? v : ('https://splus.ir/' + encodeURIComponent(vClean)),
            gap: (v) => /^https?:\/\//i.test(v) ? v : ('https://gap.im/' + encodeURIComponent(vClean)),
            igap: (v) => /^https?:\/\//i.test(v) ? v : ('https://igap.net/' + encodeURIComponent(vClean))
        };
        return urlMap[network] ? urlMap[network](value, msg) : '#';
    }

    function wpscb_esc(str){
        if(str === null || str === undefined) return '';
        if(typeof str === 'number' || typeof str === 'boolean') return String(str);
        let safeStr;
        try {
            safeStr = String(str);
        } catch(e) {
            return '';
        }

        return safeStr.replace(/[&<>"'\/\x00-\x1f\x7f-\x9f]/g, function(c){
            const entityMap = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#x27;',
                '/': '&#x2F;',
                '\x00': '',
                '\x0A': '&#x0A;',
                '\x0D': '&#x0D;'
            };
            const code = c.charCodeAt(0);
            if(code <= 0x1f || (code >= 0x7f && code <= 0x9f)) {
                if(entityMap[c]) return entityMap[c];
                return '&#x' + code.toString(16).toUpperCase().padStart(2, '0') + ';';
            }
            return entityMap[c] || c;
        });
    }

    function wpscb_applyAdvancedStyles(){
        const existingStyle = document.getElementById('wpscb-dynamic-styles');
        if(existingStyle) existingStyle.remove();

        const style = document.createElement('style');
        style.id = 'wpscb-dynamic-styles';
        let css = '#wpscb-widget-root{';
        css += '--wpscb-button-size:'+(wpscb_advanced.button_size||56)+'px;';
        css += '--wpscb-button-icon-size:'+(wpscb_advanced.button_icon_size||24)+'px;';
        css += '--wpscb-button-border-radius:'+(wpscb_advanced.button_border_radius !== undefined ? wpscb_advanced.button_border_radius : 16)+'px;';
        css += '--wpscb-button-color:'+(wpscb_advanced.button_color||'#0284c7')+';';
        css += '--wpscb-button-text-color:'+(wpscb_advanced.button_text_color||'#ffffff')+';';
        css += '--wpscb-popup-width:'+(wpscb_advanced.popup_width||340)+'px;';
        css += '--wpscb-popup-bg:'+(wpscb_advanced.popup_bg_color||'#ffffff')+';';
        css += '--wpscb-popup-header-start:'+(wpscb_advanced.popup_header_color||'#0284c7')+';';
        css += '--wpscb-popup-header-end:'+(wpscb_advanced.popup_header_color_end||'#0369a1')+';';
        css += '--wpscb-popup-text:'+(wpscb_advanced.popup_text_color||'#1e293b')+';';
        css += '--wpscb-popup-label:'+(wpscb_advanced.popup_label_color||'#64748b')+';';
        css += '--wpscb-popup-header-text:#ffffff;';
        css += '--wpscb-contact-bg:'+(wpscb_advanced.contact_bg_color||'#f8fafc')+';';
        css += '--wpscb-contact-hover:'+(wpscb_advanced.contact_hover_color||'#f1f5f9')+';';
        css += '}';

        if(wpscb_advanced.auto_dark_mode){
            const wpNow = wpscb_getWordPressTime();
            const hour = wpNow.getHours();
            const isDarkTime = hour >= 20 || hour < 7;
            if(isDarkTime){
                css += '#wpscb-widget-root{';
                css += '--wpscb-popup-bg:#0f172a;';
                css += '--wpscb-popup-text:#f8fafc;';
                css += '--wpscb-popup-label:#94a3b8;';
                css += '--wpscb-popup-header-text:#ffffff;';
                css += '--wpscb-contact-bg:#1e293b;';
                css += '--wpscb-contact-hover:#334155;';
                css += '}';
            }
        }

        if(wpscb_advanced.hide_mobile){
            css += '@media (max-width:480px){#wpscb-widget-root{display:none!important;}}';
        }

        if(wpscb_advanced.responsive_scale){
            css += '@media (max-width:480px){#wpscb-widget-root{--wpscb-button-size:'+(Math.max(40,(wpscb_advanced.button_size||56)*0.85))+'px;--wpscb-popup-width:calc(100vw - 32px);}}';
        }

        style.textContent = css;
        document.head.appendChild(style);
    }

    function wpscb_trackClick(c){
        if(!c || !c.network || !WPSCB_FRONT.ajaxUrl) return;
        try {
            const isMobile = /Mobi|Android|iPhone|iPad|iPod/i.test(navigator.userAgent || '') || window.innerWidth <= 768;
            const fd = new FormData();
            fd.append('action', 'wpscb_track_click');
            fd.append('network', String(c.network));
            fd.append('contact_id', c.id ? String(c.id) : '');
            fd.append('contact_name', c.name ? String(c.name) : '');
            fd.append('page_url', (window.location.pathname || '/') + (window.location.search || ''));
            fd.append('device', isMobile ? 'mobile' : 'desktop');

            if(navigator.sendBeacon){
                navigator.sendBeacon(WPSCB_FRONT.ajaxUrl, fd);
            } else if(window.fetch){
                fetch(WPSCB_FRONT.ajaxUrl, { method: 'POST', body: fd, keepalive: true }).catch(function(){});
            }
        } catch(e){}
    }

    function wpscb_render(){
        if(!wpscb_contacts || !wpscb_contacts.length) return;

        const available = wpscb_contacts.filter(function(c){
            return wpscb_isContactAvailable(c.availability);
        });

        // اگر خارج از ساعت کاری باشد، همه را نمایش می‌دهیم همراه با پیام اطلاع‌رسانی (BUG-6)
        const isAllOffline = available.length === 0;
        const contactsToDisplay = isAllOffline ? wpscb_contacts : available;

        wpscb_applyAdvancedStyles();

        const widgetContainer = document.createElement('div');
        widgetContainer.className = 'wpscb-widget-wpscb_root';

        const fab = document.createElement('button');
        fab.type = 'button';
        fab.className = 'wpscb-fab';
        fab.setAttribute('aria-label', wpscb_i18n.chat || 'گفتگو و تماس');
        fab.setAttribute('aria-expanded', 'false');
        fab.setAttribute('aria-haspopup', 'dialog');

        const wpscb_chatIcon = '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>';

        const mode = wpscb_advanced.button_mode || 'icon';
        if(mode === 'text' && wpscb_advanced.button_text){
            const iconSize = Math.max(8, Math.round((wpscb_advanced.button_icon_size || 24) * 0.4));
            fab.textContent = wpscb_advanced.button_text || wpscb_i18n.chat || 'تماس و پشتیبانی';
            fab.style.fontSize = 'var(--wpscb-button-icon-size)';
            fab.style.padding = iconSize + 'px 18px';
            fab.style.width = 'auto';
        } else if(mode === 'image' && wpscb_advanced.button_image_url){
            fab.innerHTML = '<img src="'+wpscb_esc(wpscb_advanced.button_image_url)+'" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:var(--wpscb-button-border-radius, 16px);" />';
            fab.style.backgroundColor = 'transparent';
            fab.style.boxShadow = 'none';
        } else {
            if(wpscb_advanced.button_icon_svg){
                fab.innerHTML = wpscb_advanced.button_icon_svg;
            } else {
                fab.innerHTML = wpscb_chatIcon;
            }
        }

        fab.onclick = wpscb_togglePopup;

        const displayMode = wpscb_advanced.display_mode || 'popup';

        if(displayMode === 'direct'){
            const directContainer = document.createElement('div');
            directContainer.className = 'wpscb-direct-icons wpscb-direct-hidden';

            contactsToDisplay.forEach(function(c, idx){
                const url = wpscb_buildURL(c.network, c.value, c.message);
                const a = document.createElement('a');
                a.href = url;
                if(!url.startsWith('tel:') && !url.startsWith('sms:')){
                    a.target = '_blank';
                    a.rel = 'noopener';
                }
                a.className = 'wpscb-direct-icon';
                a.setAttribute('aria-label', c.name || c.network);
                a.setAttribute('data-tooltip', c.name || c.network);
                a.style.transitionDelay = (idx * 40) + 'ms';
                a.innerHTML = wpscb_getNetworkIcon(c.network);
                a.addEventListener('click', function(){ wpscb_trackClick(c); });
                directContainer.appendChild(a);
            });

            widgetContainer.appendChild(fab);
            widgetContainer.appendChild(directContainer);
            wpscb_root.appendChild(widgetContainer);

            document.addEventListener('click', function(e){
                if(wpscb_isOpen && !directContainer.contains(e.target) && !fab.contains(e.target)){
                    wpscb_closePopup();
                }
            });

        } else {
            const popup = document.createElement('div');
            popup.className = 'wpscb-popup';
            popup.style.display = 'none';
            popup.setAttribute('role', 'dialog');
            popup.setAttribute('aria-modal', 'true');
            popup.setAttribute('aria-label', wpscb_esc(wpscb_advanced.popup_title || wpscb_i18n.chat || 'راه‌های ارتباط با ما'));

            const offlineBanner = isAllOffline ? '<div class="wpscb-offline-banner" style="background:#fef2f2;color:#dc2626;padding:8px 12px;font-size:12px;text-align:center;border-bottom:1px solid #fee2e2;">در حال حاضر خارج از ساعات کاری هستیم، اما پیام شما ثبت می‌شود.</div>' : '';

            popup.innerHTML = `
                <div class="wpscb-popup-header">
                    <span>${wpscb_esc(wpscb_advanced.popup_title || wpscb_i18n.chat || 'راه‌های ارتباط با ما')}</span>
                    <button type="button" class="wpscb-popup-close" aria-label="بستن">✕</button>
                </div>
                ${offlineBanner}
                <div class="wpscb-popup-body">
                    ${contactsToDisplay.map((c, idx) => {
                        const url = wpscb_buildURL(c.network, c.value, c.message);
                        const isDirectAction = url.startsWith('tel:') || url.startsWith('sms:');
                        const targetAttr = isDirectAction ? '' : 'target="_blank" rel="noopener"';

                        const avatar = c.photo_url ?
                            `<img src="${wpscb_esc(c.photo_url)}" alt="" class="wpscb-contact-avatar" />` :
                            `<span class="wpscb-contact-avatar-icon">${wpscb_getNetworkIcon(c.network)}</span>`;

                        let avail = '';
                        if(c.availability && typeof c.availability === 'object' && !Array.isArray(c.availability)){
                            const hasDefined = Object.keys(c.availability).some(function(day){
                                return Array.isArray(c.availability[day]) && c.availability[day].length > 0 &&
                                    c.availability[day].some(function(s){ return s && s.start && s.end; });
                            });
                            if(hasDefined){
                                const wpNow = wpscb_getWordPressTime();
                                const dayNames = ['sun','mon','tue','wed','thu','fri','sat'];
                                const currentDay = dayNames[wpNow.getDay()];
                                const todaySlots = (c.availability[currentDay] || []).filter(function(s){ return s && s.start && s.end; });
                                if(todaySlots.length > 0){
                                    const firstSlot = todaySlots[0];
                                    const lastSlot = todaySlots[todaySlots.length - 1];
                                    if(!(firstSlot.start === '00:00' && lastSlot.end === '23:59')){
                                        avail = '<div class="wpscb-contact-time" style="color:var(--wpscb-popup-label);">پاسخگویی: '+wpscb_esc(firstSlot.start)+' تا '+wpscb_esc(lastSlot.end)+'</div>';
                                    }
                                }
                            }
                        }

                        return `<a href="${wpscb_esc(url)}" ${targetAttr} class="wpscb-contact-item" data-contact-idx="${idx}">
                            ${avatar}
                            <div class="wpscb-contact-info">
                                <div class="wpscb-contact-name">${wpscb_esc(c.name || 'پشتیبانی')}</div>
                                ${avail}
                            </div>
                        </a>`;
                    }).join('')}
                </div>
            `;

            widgetContainer.appendChild(fab);
            widgetContainer.appendChild(popup);
            wpscb_root.appendChild(widgetContainer);

            popup.querySelector('.wpscb-popup-close').onclick = wpscb_togglePopup;

            popup.addEventListener('click', function(e){
                const item = e.target.closest ? e.target.closest('a.wpscb-contact-item') : null;
                if(item){
                    const idx = parseInt(item.getAttribute('data-contact-idx'), 10);
                    if(!isNaN(idx) && contactsToDisplay[idx]){
                        wpscb_trackClick(contactsToDisplay[idx]);
                    }
                }
            });

            document.addEventListener('click', function(e){
                if(wpscb_isOpen && !popup.contains(e.target) && !fab.contains(e.target)){
                    wpscb_closePopup();
                }
            });
        }

        // بستن با کلید Escape (A11Y-3)
        document.addEventListener('keydown', function(e){
            if(wpscb_isOpen && (e.key === 'Escape' || e.keyCode === 27)){
                wpscb_closePopup();
                const btn = wpscb_root.querySelector('.wpscb-fab');
                if(btn) btn.focus();
            }
        });
    }

    function wpscb_togglePopup(){
        wpscb_isOpen ? wpscb_closePopup() : wpscb_openPopup();
    }

    function wpscb_openPopup(){
        const displayMode = wpscb_advanced.display_mode || 'popup';
        if(displayMode === 'direct'){
            const direct = wpscb_root.querySelector('.wpscb-direct-icons');
            if(direct) direct.classList.remove('wpscb-direct-hidden');
        } else {
            const popup = wpscb_root.querySelector('.wpscb-popup');
            if(popup) popup.style.display = 'flex';
        }
        const fab = wpscb_root.querySelector('.wpscb-fab');
        if(fab) fab.setAttribute('aria-expanded', 'true');
        wpscb_isOpen = true;
    }

    function wpscb_closePopup(){
        const displayMode = wpscb_advanced.display_mode || 'popup';
        if(displayMode === 'direct'){
            const direct = wpscb_root.querySelector('.wpscb-direct-icons');
            if(direct) direct.classList.add('wpscb-direct-hidden');
        } else {
            const popup = wpscb_root.querySelector('.wpscb-popup');
            if(popup) popup.style.display = 'none';
        }
        const fab = wpscb_root.querySelector('.wpscb-fab');
        if(fab) fab.setAttribute('aria-expanded', 'false');
        wpscb_isOpen = false;
    }

        wpscb_render();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', wpscb_init );
    } else {
        wpscb_init();
    }
})();
