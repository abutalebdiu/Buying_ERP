{{--
    Alias layout. 13 Blades (user auth, cookie, pages, policy) extend
    `web.layouts.frontend`, which never existed — every one of them returned a 500.
    They render inside the public site chrome, so this forwards to the real layout
    rather than duplicating it. Their @push('script') / @push('script-lib') /
    @push('style') stacks are rendered by web.layouts.master.
--}}
@extends('web.layouts.master')
