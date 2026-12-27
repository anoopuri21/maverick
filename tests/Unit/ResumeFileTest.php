<?php

namespace Tests\Unit;

use App\Support\ResumeFile;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ResumeFileTest extends TestCase
{
    private const VALID_DOCX = 'UEsDBBQAAAAIAE5Wm12T+DSMdwAAAJcAAAATAAAAW0NvbnRlbnRfVHlwZXNdLnhtbD2OQQ7CMAwEv1Llikg+0PbCHTjwAStxkKXYjpxQ4Pc0QupxtTujnR/fim2dbxuaUcLpDtavwLi48FZLIWl8MUr3Hy5uuqj0PQxocVBroQidVMImyWtF2VdZjaG3s+ZMEQ9+2KppxNZInlz80TCQnIY+rHP4//kBUEsDBBQAAAAIAE5Wm11M12HDXAAAAGkAAAARAAAAd29yZC9kb2N1bWVudC54bWxFzEEKgCAQQNGrRAdookULMe9iaiU4M+IY1u1z1/Lz4OumPLsbA9XhwUSi2jZetWYFIO4KaGXiHKjbwQVt7VlOaFx8LuyCSKQTEyzzvALaSKPRTe3sXzAa/rn5AFBLAQIUAxQAAAAIAE5Wm12T+DSMdwAAAJcAAAATAAAAAAAAAAAAAACAAQAAAABbQ29udGVudF9UeXBlc10ueG1sUEsBAhQDFAAAAAgATlabXUzXYcNcAAAAaQAAABEAAAAAAAAAAAAAAIABqAAAAHdvcmQvZG9jdW1lbnQueG1sUEsFBgAAAAACAAIAgAAAADMBAAAAAA==';

    private const INVALID_DOCX = 'UEsDBBQAAAAIAE5Wm12T+DSMdwAAAJcAAAATAAAAW0NvbnRlbnRfVHlwZXNdLnhtbD2OQQ7CMAwEv1Llikg+0PbCHTjwAStxkKXYjpxQ4Pc0QupxtTujnR/fim2dbxuaUcLpDtavwLi48FZLIWl8MUr3Hy5uuqj0PQxocVBroQidVMImyWtF2VdZjaG3s+ZMEQ9+2KppxNZInlz80TCQnIY+rHP4//kBUEsDBBQAAAAIAE5Wm13Ix2WkGAAAABYAAAARAAAAd29yZC9kb2N1bWVudC54bWyzycsv0U3ULc8vStFNyU8uzU3NK9G3AwBQSwECFAMUAAAACABOVptdk/g0jHcAAACXAAAAEwAAAAAAAAAAAAAAgAEAAAAAW0NvbnRlbnRfVHlwZXNdLnhtbFBLAQIUAxQAAAAIAE5Wm13Ix2WkGAAAABYAAAARAAAAAAAAAAAAAACAAagAAAB3b3JkL2RvY3VtZW50LnhtbFBLBQYAAAAAAgACAIAAAADvAAAAAAA=';

    public function test_valid_docx_is_detected_from_its_contents(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'resume.docx',
            (string) base64_decode(self::VALID_DOCX, true)
        );

        $this->assertSame('docx', ResumeFile::detect($file));
    }

    public function test_docx_entry_names_without_word_xml_are_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'resume.docx',
            (string) base64_decode(self::INVALID_DOCX, true)
        );

        $this->assertNull(ResumeFile::detect($file));
    }
}
