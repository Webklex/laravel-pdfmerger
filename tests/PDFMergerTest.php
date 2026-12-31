<?php

namespace Webklex\PDFMerger\Test;

use Illuminate\Filesystem\Filesystem;
use Webklex\PDFMerger\Facades\PDFMergerFacade;
use Webklex\PDFMerger\PDFMerger;
use Webklex\PDFMerger\Test\Support\Pdf;

class PDFMergerTest extends TestCase
{
    private function merger(): PDFMerger
    {
        return $this->app->make('PDFMerger')->init();
    }

    public function test_it_merges_every_page_of_every_file(): void
    {
        $merger = $this->merger()
            ->addPDF($this->fixture('one.pdf', Pdf::pages(1)))
            ->addPDF($this->fixture('three.pdf', Pdf::pages(3)))
            ->addPDF($this->fixture('another-one.pdf', Pdf::pages(1)));
        $merger->merge();

        $this->assertCount(5, Pdf::pageSizes($merger->output()));
    }

    public function test_it_merges_only_the_selected_pages_in_the_given_order(): void
    {
        // Every page has a different height, so it can be identified in the result.
        $source = $this->fixture('source.pdf', Pdf::make([[100, 110], [100, 120], [100, 130]]));

        $merger = $this->merger()->addPDF($source, [3, 1]);
        $merger->merge();

        $this->assertSame([[100.0, 130.0], [100.0, 110.0]], Pdf::pageSizes($merger->output()));
    }

    public function test_it_keeps_the_size_and_orientation_of_each_page(): void
    {
        $merger = $this->merger()
            ->addPDF($this->fixture('a4-landscape.pdf', Pdf::make([[297, 210]])))
            ->addPDF($this->fixture('a5-portrait.pdf', Pdf::make([[148, 210]])));
        $merger->merge();

        $this->assertSame([[297.0, 210.0], [148.0, 210.0]], Pdf::pageSizes($merger->output()));
    }

    public function test_an_orientation_given_for_a_file_only_applies_to_that_file(): void
    {
        $merger = $this->merger()
            ->addPDF($this->fixture('rotated.pdf', Pdf::make([[210, 297]])), 'all', 'L')
            ->addPDF($this->fixture('untouched.pdf', Pdf::make([[210, 297]])));
        $merger->merge();

        $this->assertSame([[297.0, 210.0], [210.0, 297.0]], Pdf::pageSizes($merger->output()));
    }

    public function test_it_rejects_a_missing_file(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('Could not locate PDF on');

        $this->merger()->addPDF($this->workDir . '/missing.pdf');
    }

    public function test_it_rejects_pages_given_as_a_string(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('pages could not be validated');

        $this->merger()->addPDF($this->fixture('three.pdf', Pdf::pages(3)), '1,3');
    }

    public function test_it_refuses_to_merge_without_files(): void
    {
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage('No PDFs to merge.');

        $this->merger()->merge();
    }

    public function test_it_merges_pdf_strings_and_removes_their_temporary_files(): void
    {
        // addString() currently writes into storage/tmp and expects the directory to exist.
        $tmpDir = storage_path('tmp');
        (new Filesystem())->ensureDirectoryExists($tmpDir);
        $before = glob($tmpDir . '/*.pdf');

        $merger = new PDFMerger(new Filesystem());
        $merger->addString(Pdf::pages(2))->addString(Pdf::pages(1));
        $merger->merge();

        $this->assertCount(3, Pdf::pageSizes($merger->output()));
        $this->assertCount(count($before) + 2, glob($tmpDir . '/*.pdf'));

        unset($merger);

        $this->assertSame($before, glob($tmpDir . '/*.pdf'));
    }

    public function test_it_saves_the_merged_document(): void
    {
        $target = $this->workDir . '/merged.pdf';

        $merger = $this->merger()->addPDF($this->fixture('two.pdf', Pdf::pages(2)));
        $merger->merge();
        $merger->save($target);

        $this->assertFileExists($target);
        $this->assertCount(2, Pdf::pageSizes(file_get_contents($target)));
    }

    public function test_it_sends_the_merged_document_as_a_download(): void
    {
        $merger = $this->merger()
            ->setFileName('labels.pdf')
            ->addPDF($this->fixture('one.pdf', Pdf::pages(1)));
        $merger->merge();

        ob_start();
        $response = $merger->download();
        $body = ob_get_clean();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame('attachment; filename="labels.pdf"', $response->headers->get('Content-Disposition'));
        $this->assertSame((string) strlen($body), $response->headers->get('Content-Length'));
        $this->assertCount(1, Pdf::pageSizes($body));
    }

    public function test_init_starts_a_new_document(): void
    {
        $merger = $this->merger()->addPDF($this->fixture('two.pdf', Pdf::pages(2)));
        $merger->merge();

        $merger->init()->addPDF($this->fixture('one.pdf', Pdf::pages(1)));
        $merger->merge();

        $this->assertCount(1, Pdf::pageSizes($merger->output()));
    }

    public function test_the_facade_resolves_the_shared_instance(): void
    {
        $this->assertInstanceOf(PDFMerger::class, PDFMergerFacade::getFacadeRoot());
        $this->assertSame($this->app->make('PDFMerger'), PDFMergerFacade::getFacadeRoot());
    }
}
