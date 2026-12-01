<?php
$bad   = 0;
$count = 0;
foreach ( array( '/app/wp-content', '/app/setup', '/app/tests' ) as $root ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root ) ) as $f ) {
		$path = $f->getPathname();
		if ( ! str_ends_with( $path, '.php' ) ) {
			continue;
		}
		$count++;
		try {
			token_get_all( file_get_contents( $path ), TOKEN_PARSE );
		} catch ( ParseError $e ) {
			$bad++;
			echo "$path:{$e->getLine()} {$e->getMessage()}\n";
		}
	}
}
echo "$count files, $bad syntax errors\n";
