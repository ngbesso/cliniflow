<?php

namespace App\Features\Shared\Application;

use Closure;

interface Transaction
{
    /**
     * Exécute le travail en entier, ou pas du tout : une exception annule
     * toutes ses écritures, puis est relancée.
     *
     * N'y mettre que les écritures. Sous MySQL, la première lecture simple
     * fige ce que voient les suivantes : lire avant de prendre un verrou
     * cacherait ce qu'un collègue vient d'écrire.
     *
     * @template T
     *
     * @param  Closure(): T  $work
     * @return T
     */
    public function run(Closure $work): mixed;
}
