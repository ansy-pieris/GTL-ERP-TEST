<?php                                                              // tells the server this file contains PHP code

namespace App\Providers\Filament;                                  // the "folder address" of this file inside the app

use App\Http\Middleware\EnsurePasswordIsChanged;                   // sends people on a temporary password to "Change your password"
use Filament\Http\Middleware\Authenticate;                         // security check: is the user logged in?
use Filament\Http\Middleware\AuthenticateSession;                  // security check: logs the user out everywhere if their password changes
use Filament\Http\Middleware\DisableBladeIconComponents;           // turns off a feature Filament doesn't need, to keep pages fast
use Filament\Http\Middleware\DispatchServingFilamentEvent;         // lets Filament run its setup before each page loads
use Filament\Pages\Dashboard;                                      // the built-in dashboard (home) page
use Filament\Panel;                                                // the "panel" object we are configuring in this file
use Filament\PanelProvider;                                        // the base class every Filament panel settings file builds on
use Filament\Support\Colors\Color;                                 // Filament's ready-made colour palettes (Amber, Emerald, Red…)
use Filament\View\PanelsRenderHook;                                // Filament's list of named spots on the page where we can insert our own views
use Filament\Widgets\AccountWidget;                                // the "Welcome, your name" box on the dashboard
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;       // security check: attaches any cookies the app prepared to the response
use Illuminate\Cookie\Middleware\EncryptCookies;                   // security check: scrambles cookies so they can't be read or faked
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;   // security check: blocks forms submitted from other websites (Laravel 13 name)
use Illuminate\Routing\Middleware\SubstituteBindings;              // turns IDs in web addresses into real records (e.g. /customers/5 → customer 5)
use Illuminate\Session\Middleware\StartSession;                    // starts the session that remembers who is logged in
use Illuminate\View\Middleware\ShareErrorsFromSession;             // makes form error messages available to the page


class AdminPanelProvider extends PanelProvider                     // our settings file for the staff panel, built on Filament's base class
{
    public function panel(Panel $panel): Panel                     // Filament calls this to get the panel's settings
    {
        return $panel                                              // start describing the panel, one setting per line below

            // ── Panel identity ─────────────────────────────────────────────
            ->default()                                            // this is the main panel of the app
            ->id('admin')                                          // the panel's internal name
            ->path('admin')                                        // the web address: http://gtl-erp.test/admin

            // ── Branding ───────────────────────────────────────────────────
            ->brandName('GlobalOne')                               // plain-text name used where the brand view doesn't fit (e.g. page title)
            ->brandLogo(fn () => view('filament.brand'))           // show our brand.blade.php (name + subtitle) instead of plain text
            ->brandLogoHeight('2.75rem')                           // reserve enough height for the three lines of brand text
            ->font('Poppins')                                      // main font: clean and readable for text, tables and numbers
            ->renderHook(PanelsRenderHook::HEAD_END, fn () => '<link href="https://fonts.bunny.net/css?family=lora:600,700" rel="stylesheet">')   // loads Lora into every staff page's <head> (used for headings)
            ->viteTheme('resources/css/filament/admin/theme.css')  // load our own theme (built by Vite) instead of Filament's default CSS

            // ── Login features ─────────────────────────────────────────────
            ->login()                                              // show the login page
            ->passwordReset()                                      // add a "Forgot password?" link that sends a reset email
            ->profile()                                            // add a Profile page in the user menu (change name, email, password)

            // ── After Create / Save ────────────────────────────────────────
            ->resourceCreatePageRedirect('index')                  // NEW: after Create, go back to that screen's list
            ->resourceEditPageRedirect('index')                    // NEW: after Save on an Edit page, go back to that screen's list

            // ── Notifications bell ─────────────────────────────────────────
            ->databaseNotifications()                              // show the bell (top right) with messages stored in the notifications table
            ->databaseNotificationsPolling('30s')                  // check for new messages every 30 seconds (no page refresh needed)

            // ── Colours ────────────────────────────────────────────────────
            ->colors([                                             // the colour set used across the whole panel
                'primary' => '#1BAF4D',                            // main colour: the logo's green; Filament builds all its shades from this one code
                'success' => Color::Emerald,                       // success messages and badges, e.g. "Approved"
                'warning' => Color::Amber,                         // warnings, e.g. "Pending"
                'danger'  => Color::Red,                           // errors and dangerous actions, e.g. "Rejected", delete buttons
                'info'    => Color::Sky,                           // neutral information, e.g. "Under evaluation"
                'gray'    => Color::Zinc,                          // greys for backgrounds, borders and muted text
            ])

            // ── Sidebar ────────────────────────────────────────────────────
            ->sidebarCollapsibleOnDesktop()                        // lets staff shrink the sidebar to icons for more screen space
            ->sidebarWidth('16rem')                                // open sidebar width (Filament's default is 20rem)
            ->collapsedSidebarWidth('4.5rem')                      // width when collapsed to icons only
            ->renderHook(                                          // insert our own view into a named spot on the page
                PanelsRenderHook::SIDEBAR_FOOTER,                  // the spot: the bottom of the sidebar
                fn () => view('filament.sidebar-footer'),          // what to insert: our sidebar-footer.blade.php ("System Online" box)
            )
            ->navigationGroups([                                   // fixed order of the sidebar groups (top to bottom)
                'Administration',                                  // users, roles (top)
                'Master Data',                                     // services, enquiry sources, currencies
                'Marketing',                                       // customers, enquiries (quotations added later)
            ])

            // ── Find screens automatically ────────────────────────────────
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')   // any resource we build in this folder appears in the menu
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')               // any custom page in this folder is found (ChangePassword is found here)
            ->pages([                                              // pages added by hand (not found automatically)
                Dashboard::class,                                  // the dashboard (home) page
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')         // any widget we build in this folder can be used

            // ── Dashboard boxes ────────────────────────────────────────────
            ->widgets([                                            // boxes shown on the dashboard
                AccountWidget::class,                              // "Welcome, your name" box
            ])

            // ── Security checks on every page ─────────────────────────────
            ->middleware([                                         // checks that run, in order, before every panel page loads
                EncryptCookies::class,                             // scramble cookies
                AddQueuedCookiesToResponse::class,                 // attach prepared cookies to the response
                StartSession::class,                               // start the session (remembers who is logged in)
                AuthenticateSession::class,                        // log the user out everywhere if their password changed
                ShareErrorsFromSession::class,                     // pass form errors to the page
                PreventRequestForgery::class,                      // block forms submitted from other websites
                SubstituteBindings::class,                         // turn IDs in addresses into real records
                DisableBladeIconComponents::class,                 // turn off an unneeded feature for speed
                DispatchServingFilamentEvent::class,               // let Filament run its setup
            ])
            ->authMiddleware([                                     // checks that need a logged-in user
                Authenticate::class,                               // send anyone not logged in to the login page
                EnsurePasswordIsChanged::class,                    // send anyone on a temporary password to "Change your password"
            ]);
    }
}