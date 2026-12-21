<?php

test('/up returns 200', function () {
    $this->get('/up')->assertOk();
});
