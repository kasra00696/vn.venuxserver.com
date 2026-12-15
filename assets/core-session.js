'use strict';

location.replace('/auth/session?' + new URLSearchParams({
    next: location.pathname + location.search + location.hash,
}));
