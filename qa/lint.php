<?php
/** Run php -l over plugin PHP files. */

declare(strict_types=1);

$root = dirname( __DIR__ );
$rii  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
$failures = 0;

foreach ( $rii as $file ) {
    if ( ! $file instanceof SplFileInfo || 'php' !== $file->getExtension() ) {
        continue;
    }
    $path = $file->getPathname();
    if ( false !== strpos( $path, '/tools/' ) || false !== strpos( $path, '/vendor/' ) ) {
        continue;
    }
    $cmd = 'php -l ' . escapeshellarg( $path ) . ' 2>&1';
    exec( $cmd, $output, $code );
    echo implode( "
", $output ) . "
";
    $output = array();
    if ( 0 !== $code ) {
        $failures++;
    }
}

if ( $failures > 0 ) {
    fwrite( STDERR, "PHP lint failed for {$failures} file(s).
" );
    exit( 1 );
}

echo "PHP lint passed.
";
