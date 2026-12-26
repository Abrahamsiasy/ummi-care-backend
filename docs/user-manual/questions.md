# Questions and unfinished items

These points come from the code. They are listed here instead of guessed in the manuals.

## Screens that look incomplete

1. Register mother form section numbers skip 5 and 6.  
   File: `resources/views/mothers/create.blade.php` lines 25, 52, 66, 72, 78, 87.

2. Register mother history labels are raw field names, not plain English.  
   File: `resources/views/mothers/create.blade.php` lines 73–76.

3. Consent method choices are shown as `verbal_witnessed`, `signed_paper`, `thumbprint`.  
   File: `resources/views/mothers/create.blade.php` lines 37–39.

4. Visit type choices are shown as `anc`, `pnc_mother`, `baby_checkup`, `sick_mother`, `sick_baby`.  
   File: `resources/views/visits/create.blade.php` lines 16–18.

5. Delivery edit button text is **Mother saved.**  
   File: `resources/views/mothers/show.blade.php` line 152.

6. Baby save buttons also use **Mother saved.**  
   File: `resources/views/babies/show.blade.php` lines 34 and 60.

7. Pregnancy LMP save button uses **Mother saved.**  
   File: `resources/views/mothers/show.blade.php` line 132.

8. Mother **Medications**, **Allergies**, **Complications**, and **Vaccinations** tabs list rows but have no add form.  
   File: `resources/views/mothers/show.blade.php` lines 203–240.

9. Register mother can save conditions, allergies, and medications in the service, but the website form does not show those fields.  
   Files: `app/Services/Mothers/MotherRegistrationService.php` lines 97–105; `resources/views/mothers/create.blade.php`.

10. Make primary midwife has a route, but the Midwives tab has no **Make primary** button.  
    Files: `routes/web.php` line 121; `resources/views/mothers/show.blade.php` lines 71–96.

11. Mother change-status has a route, but the mother record has no change-status form.  
    Files: `routes/web.php` line 125; `resources/views/mothers/show.blade.php`.

12. Mother delete has a route, but the mother record has no delete form.  
    Files: `routes/web.php` line 104; `resources/views/mothers/show.blade.php`.

13. Follow-up close-by-hand has a route, but the follow-up page has no close form.  
    Files: `routes/web.php` line 165; `resources/views/followups/index.blade.php`; `app/Http/Controllers/FollowupController.php` lines 45–50.

14. Referral outcome `died` only prints **Change status**. There is no form on that line.  
    File: `resources/views/referrals/show.blade.php` lines 42–44.

15. Language menu in the top bar only shows English.  
    File: `resources/views/layouts/partials/topbar.blade.php` lines 13–20.

16. Unused translation: “This tab is filled by a later module.” The views no longer print it.  
    Files: `lang/en/mothers.php` line 40; `lang/en/babies.php` line 41.

## Settings and login

17. Setting `auth.two_factor_required_roles` lists super admin, admin, and clinical lead, but login has no two-factor screen.  
    Files: `app/Services/Settings.php` line 67; `app/Http/Controllers/Auth/LoginController.php`; `resources/views/auth/login.blade.php`.

18. SMS provider is not on **System settings**. `config/sms.php` only defines `log` and `fake` drivers.  
    Files: `config/sms.php` lines 6–20; `resources/views/settings/system/index.blade.php`.

19. System settings fields are labelled with the raw key, for example `sms.enabled`.  
    File: `resources/views/settings/system/index.blade.php` lines 84–87.

20. Forgot-password submit button text is **Forgot password?**, the same as the link.  
    File: `resources/views/auth/forgot-password.blade.php` line 7.

## Scope and lists

21. Mothers list clinic filter loads every clinic, not only clinics in the user’s scope.  
    File: `app/Http/Controllers/MotherController.php` line 108.

22. Visit form clinic list loads every clinic.  
    File: `app/Http/Controllers/VisitController.php` line 183.

23. Visit form staff list loads every user.  
    File: `app/Http/Controllers/VisitController.php` line 184.

## Clinical values still empty

24. Mother temperature, pulse, and fetal heart-rate alert settings are empty, so those alerts do not fire.  
    File: `app/Services/Settings.php` lines 94–98.

25. Seeded SMS templates start as draft and begin with “Draft.” They are not sent until approved.  
    File: `database/seeders/MessageTemplateSeeder.php` lines 15–28.

## App and mother login

26. Mother website login does not exist. Mother role permissions are empty. Mother app login is API-only and off by default.  
    Files: `app/Services/RolePermissionService.php` line 69; `app/Services/Settings.php` line 88; `routes/api.php`.

27. This repository does not contain the Flutter app screens. App behaviour in the FAQ is taken from the API, not from phone UI.

28. Register mother requires area, clinic, preferred language, and LMP or EDD, but those fields are not marked required on the form.  
    Files: `app/Rules/Mothers/MotherProfileRules.php` lines 31–40; `app/Rules/Mothers/PregnancyRules.php` lines 17–18; `resources/views/mothers/create.blade.php` lines 61–64 and 79–80.

29. Extra midwives can be saved on registration, but the website form has no extra-midwife field.  
    Files: `app/Http/Requests/StoreMotherRequest.php` lines 28–29; `resources/views/mothers/create.blade.php`.

30. Mother profile edit save button uses **Mother saved.**  
    File: `resources/views/mothers/edit.blade.php` line 15.

31. Clinic delete has a route, but clinic list, show, and edit screens have no delete button.  
    Files: `routes/web.php` line 202; `resources/views/settings/facilities/index.blade.php`; `resources/views/settings/facilities/show.blade.php`; `resources/views/settings/facilities/form.blade.php`.

32. Unused translation: “Set up areas, clinics, lookup lists and schedules before staff and mothers are added.” No view prints it.  
    File: `lang/en/settings.php` line 111.

33. Outside production, draft consent texts and draft schedule templates can still be used. Production is meant to require approval.  
    Files: `app/Services/Mothers/ConsentService.php` lines 32–41; `app/Services/ScheduleGenerator.php` lines 150–157; `app/Services/Settings.php` line 72.

34. History labels on the mother record History tab are also raw field names.  
    File: `resources/views/mothers/show.blade.php` lines 185–188.

35. Follow-up close-by-hand is allowed only for a supervisor or super admin, and the page still has no close form.  
    Files: `app/Services/FollowupService.php` lines 169–172; `resources/views/followups/index.blade.php`.

36. Clinical banner help says draft values can still be used.  
    File: `lang/en/settings.php` line 50.

37. Exports page shows report keys and status values as raw codes.  
    File: `resources/views/reports/exports.blade.php` lines 8–9.
