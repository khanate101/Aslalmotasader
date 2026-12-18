(() => {
  'use strict';
  const APP_ID = '2f78fb50-c80a-4b1b-acfe-85d92821802e';
  const sdk = 'https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.page.js';
  const script = document.createElement('script');
  script.src = sdk;
  script.defer = true;
  document.head.appendChild(script);
  window.OneSignalDeferred = window.OneSignalDeferred || [];

  const banner = document.createElement('div');
  banner.id = 'asl-push-prompt';
  banner.dir = 'rtl';
  banner.innerHTML = '<div><strong>ابقَ على اطلاع بحجزك</strong><small>فعّل الإشعارات ليصلك تحديث الحجز والعروض المهمة.</small></div><button type="button">تفعيل الإشعارات</button><button type="button" aria-label="إغلاق">×</button>';
  Object.assign(banner.style, {
    position: 'fixed', zIndex: '99999', bottom: '16px', right: '16px', left: '16px',
    maxWidth: '520px', margin: 'auto', padding: '14px 16px', borderRadius: '14px',
    background: '#10263f', color: '#fff', boxShadow: '0 8px 30px #0003',
    display: 'none', alignItems: 'center', justifyContent: 'space-between', gap: '12px',
    fontFamily: 'inherit'
  });
  const copy = banner.querySelector('div');
  Object.assign(copy.style, {display:'grid',gap:'4px'});
  copy.querySelector('small').style.cssText = 'color:#dbe4ed;font-size:12px';
  const buttons = banner.querySelectorAll('button');
  Object.assign(buttons[0].style,{background:'#c8a65c',color:'#10263f',border:0,borderRadius:'8px',padding:'10px 12px',fontWeight:'700',whiteSpace:'nowrap'});
  Object.assign(buttons[1].style,{background:'transparent',color:'#fff',border:0,fontSize:'22px',cursor:'pointer'});
  document.addEventListener('DOMContentLoaded', () => document.body.appendChild(banner));

  window.OneSignalDeferred.push(async (OneSignal) => {
    try {
      await OneSignal.init({ appId: APP_ID });
      const staffId = window.ASL_ONESIGNAL_STAFF_ID ? String(window.ASL_ONESIGNAL_STAFF_ID) : '';
      if (staffId) {
        await OneSignal.login('staff-' + staffId);
        const subId = OneSignal.User.PushSubscription.id;
        if (subId) {
          await fetch('/api/push-subscription.php', {
            method:'POST', credentials:'same-origin',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({subscription_id:subId})
          });
        }
      }

      const permission = OneSignal.Notifications.permission;
      const optedIn = OneSignal.User.PushSubscription.optedIn;
      if (Notification.permission === 'default' && !optedIn) banner.style.display = 'flex';
      buttons[1].addEventListener('click', () => banner.remove());
      buttons[0].addEventListener('click', async () => {
        try {
          await OneSignal.Notifications.requestPermission();
          banner.remove();
          if (staffId) {
            const subId = OneSignal.User.PushSubscription.id;
            if (subId) await fetch('/api/push-subscription.php', {
              method:'POST', credentials:'same-origin',
              headers:{'Content-Type':'application/json'},
              body:JSON.stringify({subscription_id:subId})
            });
          }
        } catch (e) { console.warn('OneSignal permission request failed', e); }
      });

      const bookingForm = document.querySelector('form.booking-form');
      if (bookingForm) {
        bookingForm.addEventListener('submit', async (event) => {
          event.preventDefault();
          const subId = OneSignal.User.PushSubscription.id;
          let hidden = bookingForm.querySelector('input[name="onesignal_subscription_id"]');
          if (!hidden) {
            hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'onesignal_subscription_id';
            bookingForm.appendChild(hidden);
          }
          hidden.value = subId || '';
          bookingForm.submit();
        });
      }
    } catch (e) {
      console.warn('OneSignal initialization failed', e);
    }
  });
})();
