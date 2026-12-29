<?php
/*
 * saved.php - cart, wishlist and recently viewed products of a logged-in customer
 * are stored in data/users.json, so they are still there after the next login.
 * (Guests only have the session.)
 */

const SAVED_KEYS = ['cart', 'wishlist', 'recently_viewed'];

/* the three lists as they are in the session right now */
function sessionLists(): array
{
    $lists = [];
    foreach (SAVED_KEYS as $key) {
        $lists[$key] = $_SESSION[$key] ?? [];
    }
    return $lists;
}

/* account -> session (at the start of every request) */
function loadSavedLists(string $username): void
{
    $saved = findUser($username)['saved'] ?? null;
    if ($saved === null) {
        return;
    }
    foreach (SAVED_KEYS as $key) {
        $_SESSION[$key] = $saved[$key] ?? [];
    }
}

/* session -> account */
function storeSavedLists(string $username): void
{
    $lists = sessionLists();
    modifyJsonList(USER_FILE, 'user', function (array &$users) use ($username, $lists) {
        foreach ($users as &$u) {
            if ($u['username'] === $username) {
                $u['saved'] = $lists;
            }
        }
    });
}

/* at login: what was collected as a guest is added to what is saved in the account */
function mergeGuestLists(string $username): void
{
    $guest = sessionLists();
    $saved = findUser($username)['saved'] ?? [];

    $cart = $saved['cart'] ?? [];
    foreach ($guest['cart'] as $pid => $quantity) {
        $cart[$pid] = min(MAX_QUANTITY, ($cart[$pid] ?? 0) + $quantity);
    }
    $_SESSION['cart']     = $cart;
    $_SESSION['wishlist'] = array_values(array_unique(array_merge($saved['wishlist'] ?? [], $guest['wishlist'])));
    $_SESSION['recently_viewed'] = array_slice(array_values(array_unique(array_merge(
        $guest['recently_viewed'], $saved['recently_viewed'] ?? []))), 0, 5);

    storeSavedLists($username);
}

/* loads the lists now and saves them when the request ends, if something changed */
function syncSavedLists(): void
{
    $user = currentUser();
    if ($user !== null) {
        loadSavedLists($user);
    }
    $before = sessionLists();
    register_shutdown_function(function () use ($user, $before) {
        // not for guests, and not on the request that logs in or out
        if ($user !== null && currentUser() === $user && sessionLists() !== $before) {
            storeSavedLists($user);
        }
    });
}
