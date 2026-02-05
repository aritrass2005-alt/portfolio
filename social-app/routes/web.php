<?php

declare(strict_types=1);

return [
    ['POST', '/register', 'AuthController@register'],
    ['POST', '/login', 'AuthController@login'],
    ['POST', '/logout', 'AuthController@logout'],

    ['POST', '/post', 'PostController@create'],
    ['GET', '/feed', 'PostController@feed'],
    ['GET', '/search', 'SearchController@search'],

    ['POST', '/comment', 'CommentController@create'],
    ['POST', '/admin/post/delete', 'AdminController@deletePost'],
    ['GET', '/admin/reports', 'AdminController@reportQueue'],
];
