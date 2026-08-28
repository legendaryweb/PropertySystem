<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Tests\Support\ArchitectureTestCase;

/**
 * Phase 4.1: PIP-MCP is a thin HTTP client. It never opens the database and
 * never binds a TCP port (D §11.1, roadmap 4.1).
 */
final class PipMcpBoundaryTest extends ArchitectureTestCase
{
    /**
     * @return list<string>
     */
    private function mcpProductionFiles(): array
    {
        $files = $this->filesWithSuffix($this->projectRoot().'/PIP/mcp', 'py');

        return array_values(array_filter(
            $files,
            fn (string $f): bool => ! str_contains($f, '/tests/'),
        ));
    }

    #[Test]
    public function mcp_never_imports_a_database_driver(): void
    {
        $this->assertNoViolations(
            $this->matchingFiles(
                '/\b(psycopg|sqlalchemy|sqlite3|pymongo|django\.db|psycopg2|asyncpg|Illuminate\\\\Database)\b/',
                $this->mcpProductionFiles(),
            ),
            'PIP-MCP must not touch the database — every tool is HTTP to /api/v1',
        );
    }

    #[Test]
    public function mcp_never_binds_a_tcp_port(): void
    {
        $this->assertNoViolations(
            $this->matchingFiles(
                '/\b(HTTPServer|TCPServer|FastAPI|Flask\(|uvicorn|aiohttp|socket\.bind|\.listen\()/',
                $this->mcpProductionFiles(),
            ),
            'PIP-MCP must be stdio-only and not exposed publicly',
        );
    }

    #[Test]
    public function hermes_catalog_entry_is_stdio_without_a_public_url(): void
    {
        $manifest = $this->projectRoot().'/hermes/optional-mcps/pip/manifest.yaml';
        $this->assertFileExists($manifest);

        $text = $this->contents($manifest);
        $this->assertStringContainsString('type: stdio', $text);
        $this->assertStringNotContainsString('type: http', $text);
        $this->assertStringNotContainsString("\n  url:", $text);
        $this->assertStringNotContainsString('0.0.0.0', $text);
    }
}
