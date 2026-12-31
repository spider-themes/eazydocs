import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath( import.meta.url );
const __dirname = path.dirname( __filename );
const rootDir = path.resolve( __dirname, '..' );
const outputDir = path.resolve( rootDir, process.argv[ 2 ] || 'dist' );
const slug = 'eazydocs';

const runtimeEntries = [
	'eazydocs.php',
	'includes',
	'assets',
	'build',
	'vendor',
	'languages',
	'templates',
	'shortcodes',
	'readme.txt',
	'changelog.txt',
	'wpml-config.xml',
	'sample-data',
];

if ( fs.existsSync( path.join( rootDir, 'blocks.php' ) ) ) {
	runtimeEntries.push( 'blocks.php' );
}

const tempRoot = fs.mkdtempSync( path.join( os.tmpdir(), `${ slug }-pkg-` ) );
const stageDir = path.join( tempRoot, slug );
const zipPath = path.join( outputDir, `${ slug }.zip` );

try {
	fs.mkdirSync( outputDir, { recursive: true } );
	fs.rmSync( path.join( outputDir, slug ), { recursive: true, force: true } );
	fs.rmSync( zipPath, { force: true } );
	fs.mkdirSync( stageDir, { recursive: true } );

	for ( const entry of runtimeEntries ) {
		const src = path.join( rootDir, entry );
		if ( ! fs.existsSync( src ) ) {
			continue;
		}
		fs.cpSync( src, path.join( stageDir, entry ), {
			recursive: true,
			filter: ( itemPath ) => {
				const base = path.basename( itemPath );
				return base !== '.DS_Store' && ! base.startsWith( '._' );
			},
		} );
	}

	const requiredPaths = [
		'eazydocs.php',
		path.join( 'vendor', 'autoload.php' ),
		path.join( 'build', 'styles', 'styles.asset.php' ),
		'includes',
	];

	for ( const reqPath of requiredPaths ) {
		if ( ! fs.existsSync( path.join( stageDir, reqPath ) ) ) {
			console.error( `Missing from ${ slug } package: ${ reqPath }` );
			process.exit( 1 );
		}
	}

	if ( process.platform === 'win32' ) {
		const stageQuoted = stageDir.replace( /'/g, "''" );
		const zipQuoted = zipPath.replace( /'/g, "''" );
		const psScript = [
			'Add-Type -AssemblyName System.IO.Compression',
			'Add-Type -AssemblyName System.IO.Compression.FileSystem',
			`$src = '${ stageQuoted }'`,
			`$dst = '${ zipQuoted }'`,
			'$zip = [System.IO.Compression.ZipFile]::Open($dst, [System.IO.Compression.ZipArchiveMode]::Create)',
			'try {',
			'  Get-ChildItem -Path $src -Recurse -File | ForEach-Object {',
			`    $rel = '${ slug }/' + $_.FullName.Substring($src.Length + 1).Replace('\\', '/')`,
			'    [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $rel, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null',
			'  }',
			'} finally {',
			'  $zip.Dispose()',
			'}',
		].join( '; ' );
		execFileSync(
			'powershell.exe',
			[ '-NoProfile', '-NonInteractive', '-Command', psScript ],
			{ stdio: 'inherit' }
		);
	} else {
		execFileSync(
			'zip',
			[ '-qr', zipPath, slug, '-x', '*/.DS_Store', '*/._*' ],
			{ cwd: tempRoot, stdio: 'inherit' }
		);
	}

	const mainPhp = fs.readFileSync( path.join( stageDir, 'eazydocs.php' ), 'utf8' );
	const versionMatch = mainPhp.match( /^\s*\*\s*Version:\s*(.+)$/m );
	const version = versionMatch ? versionMatch[ 1 ].trim() : 'unknown';

	console.log( `EazyDocs production version: ${ version }` );
	console.log( `Production ZIP: ${ zipPath }` );
} finally {
	fs.rmSync( tempRoot, { recursive: true, force: true } );
}
