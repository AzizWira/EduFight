<?php
return [
  'google'=>['client_id'=>env('GOOGLE_CLIENT_ID'),'client_secret'=>env('GOOGLE_CLIENT_SECRET'),'redirect'=>env('GOOGLE_REDIRECT_URI'),'redirect_alternates'=>env('GOOGLE_ADDITIONAL_REDIRECT_URIS','')],
  'gemini'=>['api_key'=>env('GEMINI_API_KEY'),'model'=>env('GEMINI_MODEL','gemini-2.5-flash')],
  'pusher'=>['app_id'=>env('PUSHER_APP_ID'),'key'=>env('PUSHER_APP_KEY'),'secret'=>env('PUSHER_APP_SECRET'),'cluster'=>env('PUSHER_APP_CLUSTER','ap1')],
];
