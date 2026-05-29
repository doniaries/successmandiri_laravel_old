<?php
\ = new DirectoryIterator('app/Http/Controllers/Api');
foreach (\ as \) {
    if (\->isFile() && \->getExtension() == 'php') {
        \ = file_get_contents(\->getPathname());
        if (strpos(\, '->paginate') !== false && strpos(\, '->latest()') === false && strpos(\, 'orderBy') === false) {
            \ = str_replace('->paginate', '->latest()->paginate', \);
            file_put_contents(\->getPathname(), \);
            echo 'Updated ' . \->getFilename() . PHP_EOL;
        }
    }
}
